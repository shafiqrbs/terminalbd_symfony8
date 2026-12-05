<?php

namespace App\Medicine\Repository;

use App\Medicine\Entity\MedicineDamage;
use App\Medicine\Entity\MedicinePurchaseItem;
use App\Medicine\Entity\MedicinePurchaseReturnItem;
use App\Medicine\Entity\MedicineSalesItem;
use App\Medicine\Entity\MedicineSalesReturn;
use App\Medicine\Entity\MedicineStock;
use App\Medicine\Entity\MedicineStockAdjustment;
use App\Medicine\Entity\MedicineStockHistory;
use App\Medicine\Entity\MedicineTransferItem;
use App\Medicine\EventListener\MedicineStockHistoryListener;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityRepository;
use InvalidArgumentException;

/**
 * Repository for MedicineStockHistory (medicine_stock_history): the Medicine
 * stock ledger. Requirements: docs/plans/medicine-stock-history-spec.md;
 * plan and decisions: docs/plans/medicine-stock-history.md.
 *
 * The ledger is kept per medicine (MedicineStock), because remainingQuantity
 * is one total per medicine. A row is written when the stock total actually
 * changes, so every row's closingQuantity equals remainingQuantity at that
 * moment, and the chain runs: opening of a row = closing of the row before it.
 *
 * How it is called: MedicineStockHistoryListener queues the stock lines each
 * flush adds, changes or deletes, and MedicineStockRepository::remainingQnt()
 * (which every stock update path ends in) passes them to syncStock() in the
 * same transaction as the new stock total. record() / recordReversal() write
 * a single line directly. Writing a line again adds nothing (no duplicates);
 * after an edit only the difference is written; a deleted line is reversed.
 *
 * Each write runs in a database transaction and locks the medicine_stock row
 * (SELECT ... FOR UPDATE), so two requests cannot read the same opening.
 *
 * @extends EntityRepository<MedicineStockHistory>
 */
class MedicineStockHistoryRepository extends EntityRepository
{
    public const PURCHASE = 'purchase';
    public const PURCHASE_RETURN = 'purchase-return';
    public const SALES = 'sales';
    public const SALES_RETURN = 'sales-return';
    public const DAMAGE = 'damage';
    public const ADJUSTMENT = 'adjustment';
    public const TRANSFER = 'transfer';
    /** Correction row: stock changed without a ledger entry (e.g. legacy app, full recalculation). */
    public const RECONCILE = 'reconcile';
    /** First backfilled row of a medicine: MedicineStock::openingQuantity. */
    public const OPENING = 'opening';

    /**
     * Backfill sources, one query per process, for one medicine (:stock).
     * Columns: id, at / at2 (date, fallback date), qty (signed effect on remainingQuantity), pp, sp.
     * Each mirrors the sum MedicineStockRepository uses for that total.
     *
     * @var array<string, array{0: string, 1: string, 2: string}> process => [link column, type column, SQL]
     */
    private const BACKFILL_SOURCES = [
        self::PURCHASE => ['purchaseItem_id', 'purchaseQuantity',
            "SELECT i.id, p.receiveDate at, p.created at2, COALESCE(i.quantity,0) + COALESCE(i.bonusQuantity,0) qty, i.purchasePrice pp, i.salesPrice sp
             FROM medicine_purchase_item i JOIN medicine_purchase p ON p.id = i.medicinePurchase_id
             WHERE i.medicineStock_id = :stock AND p.process = 'Approved'"],
        self::SALES => ['salesItem_id', 'salesQuantity',
            'SELECT i.id, i.created at, s.created at2, -COALESCE(i.quantity,0) qty, i.purchasePrice pp, i.salesPrice sp
             FROM medicine_sales_item i LEFT JOIN medicine_sales s ON s.id = i.medicineSales_id
             WHERE i.medicineStock_id = :stock'],
        self::SALES_RETURN => ['salesReturnItem_id', 'salesReturnQuantity',
            'SELECT r.id, r.created at, r.updated at2, COALESCE(r.quantity,0) qty, NULL pp, r.salesPrice sp
             FROM medicine_sales_return r WHERE r.medicineStock_id = :stock'],
        self::PURCHASE_RETURN => ['purchaseReturnItem_id', 'purchaseReturnQuantity',
            'SELECT i.id, r.created at, r.updated at2, -COALESCE(i.quantity,0) qty, i.purchasePrice pp, NULL sp
             FROM medicine_purchase_return_item i LEFT JOIN medicine_purchase_return r ON r.id = i.medicinePurchaseReturn_id
             WHERE i.medicineStock_id = :stock'],
        self::DAMAGE => ['damageItem_id', 'damageQuantity',
            'SELECT d.id, d.created at, d.updated at2, -COALESCE(d.quantity,0) qty, d.purchasePrice pp, NULL sp
             FROM medicine_damage d WHERE d.medicineStock_id = :stock'],
        self::ADJUSTMENT => ['adjustmentItem_id', 'adjustmentQuantity',
            'SELECT a.id, a.created at, a.updated at2, COALESCE(a.quantity,0) + COALESCE(a.bonus,0) qty, NULL pp, NULL sp
             FROM medicine_stock_adjustment a WHERE a.medicineStock_id = :stock'],
    ];

    /** Rows per multi-row INSERT in backfill. */
    private const BACKFILL_BATCH = 500;

    /** process => [source class, history link property, type column setter, direction] */
    private const PROCESSES = [
        self::PURCHASE        => [MedicinePurchaseItem::class, 'purchaseItem', 'setPurchaseQuantity', 1],
        self::PURCHASE_RETURN => [MedicinePurchaseReturnItem::class, 'purchaseReturnItem', 'setPurchaseReturnQuantity', -1],
        self::SALES           => [MedicineSalesItem::class, 'salesItem', 'setSalesQuantity', -1],
        self::SALES_RETURN    => [MedicineSalesReturn::class, 'salesReturnItem', 'setSalesReturnQuantity', 1],
        self::DAMAGE          => [MedicineDamage::class, 'damageItem', 'setDamageQuantity', -1],
        self::ADJUSTMENT      => [MedicineStockAdjustment::class, 'adjustmentItem', 'setAdjustmentQuantity', 1],
        self::TRANSFER        => [MedicineTransferItem::class, 'itemTransfer', 'setTransferQuantity', -1],
    ];

    /** Quantities are compared after rounding to this many decimals. */
    private const PRECISION = 4;

    /**
     * Write the ledger row for $source, a transaction line of type $process.
     * Returns the movement row, or null when nothing changed.
     */
    public function record(MedicineStock $stock, string $process, object $source): ?MedicineStockHistory
    {
        return $this->writeMovements($stock, [$this->lineMovement($process, $source)])[0] ?? null;
    }

    /**
     * Write the ledger rows for everything that changed a medicine's stock:
     * reversals of deleted lines, then the current state of changed lines, in
     * one locked transaction. Called by MedicineStockRepository::remainingQnt()
     * with what MedicineStockHistoryListener queued. With nothing queued, it
     * only adds a reconcile row if the stock moved outside the ledger.
     *
     * @param array<int, array{0: string, 1: object}> $lines [process, source line]
     * @param array<int, array{0: string, 1: float}> $reversals [process, net already recorded]
     *
     * @return list<MedicineStockHistory>
     */
    public function syncStock(MedicineStock $stock, array $lines = [], array $reversals = []): array
    {
        $movements = [];
        foreach ($reversals as [$process, $net]) {
            $this->definition($process);
            $movements[] = [$process, static fn (): float => -$net, [], []];
        }
        foreach ($lines as [$process, $source]) {
            $movements[] = $this->lineMovement($process, $source);
        }

        return $this->writeMovements($stock, $movements);
    }

    /**
     * For code that updates remainingQuantity with raw SQL instead of
     * MedicineStockRepository::remainingQnt(): write what the listener queued
     * for these medicines. Call it after the SQL update, in the same transaction.
     *
     * @param iterable<int|MedicineStock> $stocks medicines or their ids
     */
    public function syncQueued(iterable $stocks): void
    {
        $em = $this->getEntityManager();
        foreach ($stocks as $stock) {
            $stock = $stock instanceof MedicineStock ? $stock : $em->find(MedicineStock::class, $stock);
            if ($stock instanceof MedicineStock) {
                [$lines, $reversals] = MedicineStockHistoryListener::take($stock);
                $this->syncStock($stock, $lines, $reversals);
            }
        }
    }

    /** @return array{0: string, 1: callable(): float, 2: array<string, object>, 3: array{0: ?float, 1: ?float}} */
    private function lineMovement(string $process, object $source): array
    {
        [$class, $link] = $this->definition($process);
        if (!$source instanceof $class) {
            throw new InvalidArgumentException(sprintf('Process "%s" expects %s, got %s.', $process, $class, $source::class));
        }

        return [
            $process,
            // evaluated inside the lock, so two requests for one line cannot both write it
            fn (): float => $this->contribution($process, $source) - $this->recordedNet($source, $process),
            [$link => $source],
            $this->prices($process, $source),
        ];
    }

    /**
     * Write the reversing row for a line that has been deleted. $net is the
     * value recordedNet() returned before the line was removed.
     */
    public function recordReversal(MedicineStock $stock, string $process, float $net): ?MedicineStockHistory
    {
        return $this->syncStock($stock, [], [[$process, $net]])[0] ?? null;
    }

    /** Signed quantity already in the ledger for this line (0 when none). */
    public function recordedNet(object $source, string $process): float
    {
        [, $link] = $this->definition($process);
        if (null === $source->getId()) {
            return 0.0;
        }

        $sum = $this->createQueryBuilder('e')
            ->select('COALESCE(SUM(e.quantity), 0)')
            ->where("e.{$link} = :source")
            ->andWhere('e.process = :process')
            ->setParameter('source', $source)
            ->setParameter('process', $process)
            ->getQuery()
            ->getSingleScalarResult();

        return (float) $sum;
    }

    /** The most recent ledger row of a medicine, or null. */
    public function findLastForStock(MedicineStock $stock): ?MedicineStockHistory
    {
        return $this->findOneBy(['item' => $stock], ['id' => 'DESC']);
    }

    /**
     * Signed effect of a line on remainingQuantity, computed the same way as
     * MedicineStockRepository::remainingQnt() and the *StockUpdate() sums.
     */
    private function contribution(string $process, object $source): float
    {
        return match ($process) {
            // purchaseStockItemUpdate() counts only lines of approved purchases, bonus included
            self::PURCHASE => 'Approved' === $source->getMedicinePurchase()?->getProcess()
                ? (float) $source->getQuantity() + (float) $source->getBonusQuantity()
                : 0.0,
            self::SALES => -(float) $source->getQuantity(),
            self::SALES_RETURN => (float) $source->getQuantity(),
            self::PURCHASE_RETURN => -(float) $source->getQuantity(),
            self::DAMAGE => -(float) $source->getQuantity(),
            // quantity and bonus are stored signed (Minus mode negative). Like
            // adjustmentStockItemUpdate(), every adjustment counts whatever its
            // process; in practice the total is only recalculated on approval.
            self::ADJUSTMENT => (float) $source->getQuantity() + (float) $source->getBonus(),
            // NOTE: transfer items do not change remainingQuantity today (see the plan)
            self::TRANSFER => -(float) $source->getQuantity(),
        };
    }

    /** @return array{0: ?float, 1: ?float} [purchasePrice, salesPrice] */
    private function prices(string $process, object $source): array
    {
        return match ($process) {
            self::SALES => [(float) $source->getPurchasePrice(), (float) $source->getSalesPrice()],
            self::SALES_RETURN => [null, (float) $source->getSalesPrice()],
            self::PURCHASE => [(float) $source->getPurchasePrice(), (float) $source->getSalesPrice()],
            self::PURCHASE_RETURN, self::DAMAGE, self::TRANSFER => [(float) $source->getPurchasePrice(), null],
            default => [null, null],
        };
    }

    /** @return array{0: class-string, 1: string, 2: string, 3: int} */
    private function definition(string $process): array
    {
        if (!isset(self::PROCESSES[$process])) {
            throw new InvalidArgumentException(sprintf('Unknown stock history process "%s".', $process));
        }

        return self::PROCESSES[$process];
    }

    /**
     * Lock the medicine, read its current remainingQuantity, and append rows so
     * the chain ends at that quantity: a reconcile row first if stock changed
     * outside the ledger, then one row per movement. Each movement's signed
     * quantity comes from its callable, evaluated after the lock is taken.
     *
     * @param list<array{0: string, 1: callable(): float, 2: array<string, object>, 3: array{0?: ?float, 1?: ?float}}> $movements
     *        [process, delta, history link property => source, [purchasePrice, salesPrice]]
     *
     * @return list<MedicineStockHistory> the movement rows written (reconcile rows excluded)
     */
    private function writeMovements(MedicineStock $stock, array $movements): array
    {
        $em = $this->getEntityManager();
        $written = [];

        $rows = $em->wrapInTransaction(function () use ($em, $stock, $movements, &$written): array {
            // reloads remainingQuantity from the database under SELECT ... FOR UPDATE
            $em->refresh($stock, LockMode::PESSIMISTIC_WRITE);
            $current = round((float) $stock->getRemainingQuantity(), self::PRECISION);

            $deltas = [];
            foreach ($movements as $i => [, $delta]) {
                $deltas[$i] = round($delta(), self::PRECISION);
            }
            $total = array_sum($deltas);

            $lastClosing = $this->lastClosing($stock);
            // first row of a medicine: opening = the stock before these movements
            $opening = round($lastClosing ?? ($current - $total), self::PRECISION);

            $gap = round($current - ($opening + $total), self::PRECISION);
            if (0.0 !== $gap) {
                $em->persist($written[] = $this->newRow($stock, self::RECONCILE, $opening, $gap));
                $opening = round($opening + $gap, self::PRECISION);
            }

            $rows = [];
            foreach ($movements as $i => [$process, , $links, $prices]) {
                $delta = $deltas[$i];
                if (0.0 === $delta) {
                    continue;
                }
                [, , $typeSetter, $direction] = $this->definition($process);
                $row = $this->newRow($stock, $process, $opening, $delta);
                $row->{$typeSetter}($delta * $direction);
                foreach ($links as $property => $source) {
                    $row->{'set' . ucfirst($property)}($source);
                }
                $row->setPurchasePrice($prices[0] ?? null);
                $row->setSalesPrice($prices[1] ?? null);
                $em->persist($written[] = $rows[] = $row);
                $opening = $row->getClosingQuantity();
            }

            return $rows;
        });

        // Committed rows are not kept in the unit of work: they point at source
        // lines that a controller may delete later in the same request, and the
        // database (ON DELETE SET NULL) handles that, not Doctrine.
        foreach ($written as $entity) {
            $em->detach($entity);
        }

        return $rows;
    }

    /** closingQuantity of the latest row of a medicine, read without loading the entity. */
    private function lastClosing(MedicineStock $stock): ?float
    {
        $closing = $this->createQueryBuilder('e')
            ->select('e.closingQuantity')
            ->where('e.item = :stock')
            ->setParameter('stock', $stock)
            ->orderBy('e.id', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();

        return null === $closing ? null : (float) $closing['closingQuantity'];
    }

    private function newRow(MedicineStock $stock, string $process, float $opening, float $quantity): MedicineStockHistory
    {
        return (new MedicineStockHistory())
            ->setMedicineConfig($stock->getMedicineConfig())
            ->setItem($stock)
            ->setProcess($process)
            ->setOpening($opening)
            ->setOpeningQuantity($opening)
            ->setQuantity($quantity)
            ->setClosingQuantity(round($opening + $quantity, self::PRECISION));
    }

    /**
     * Step 3 backfill for one medicine that has no ledger rows yet: replay its
     * opening quantity and every past stock line in date order, then a
     * reconcile row if the replay does not end at remainingQuantity. Rows are
     * linked to their source lines, so later edits of an old line only write
     * the difference. Medicines that already have rows are left alone.
     *
     * With $write = false nothing is written; the result is the same.
     *
     * @return array{status: string, rows: int, events: int, gap: float, closing: float}
     *         status: written | dry-run | skipped (has rows) | empty | missing
     */
    public function backfillStock(int $stockId, bool $write): array
    {
        $conn = $this->getEntityManager()->getConnection();

        $run = function () use ($conn, $stockId, $write): array {
            // same lock the live writer takes, so the two never interleave
            $stock = $conn->fetchAssociative(
                'SELECT id, medicineConfig_id, openingQuantity, remainingQuantity, created FROM medicine_stock WHERE id = ?' . ($write ? ' FOR UPDATE' : ''),
                [$stockId]
            );
            if (!$stock) {
                return ['status' => 'missing', 'rows' => 0, 'events' => 0, 'gap' => 0.0, 'closing' => 0.0];
            }
            if ($conn->fetchOne('SELECT 1 FROM medicine_stock_history WHERE item_id = ? LIMIT 1', [$stockId])) {
                return ['status' => 'skipped', 'rows' => 0, 'events' => 0, 'gap' => 0.0, 'closing' => (float) $stock['remainingQuantity']];
            }

            $order = array_flip(array_keys(self::BACKFILL_SOURCES));
            $events = [];
            foreach (self::BACKFILL_SOURCES as $process => [$link, $typeColumn, $sql]) {
                foreach ($conn->fetchAllAssociative($sql, ['stock' => $stockId]) as $e) {
                    if (0.0 !== round((float) $e['qty'], self::PRECISION)) {
                        // legacy rows can hold zero dates: use the fallback date, then the medicine's
                        $e['at'] = self::realDate($e['at']) ?? self::realDate($e['at2']) ?? self::realDate($stock['created']);
                        $events[] = $e + ['process' => $process, 'link' => $link, 'type' => $typeColumn, 'order' => $order[$process]];
                    }
                }
            }
            // chronological; same moment: purchases before sales etc., then by id
            usort($events, static fn (array $a, array $b): int => [(string) $a['at'], $a['order'], (int) $a['id']] <=> [(string) $b['at'], $b['order'], (int) $b['id']]);

            $fallback = self::realDate($stock['created']) ?? date('Y-m-d H:i:s');
            $base = ['medicineConfig_id' => $stock['medicineConfig_id'], 'item_id' => $stockId];
            $rows = [];
            $running = 0.0;
            $add = function (string $process, float $qty, ?string $at, array $extra = []) use (&$rows, &$running, $base, $fallback): void {
                $opening = $running;
                $running = round($running + $qty, self::PRECISION);
                $rows[] = $base + [
                    'process' => $process, 'opening' => $opening, 'openingQuantity' => $opening,
                    'quantity' => $qty, 'closingQuantity' => $running, 'created' => $at ?: $fallback,
                ] + $extra;
            };

            $openingQty = round((float) $stock['openingQuantity'], self::PRECISION);
            if (0.0 !== $openingQty) {
                $add(self::OPENING, $openingQty, self::realDate($stock['created']));
            }
            foreach ($events as $e) {
                $qty = round((float) $e['qty'], self::PRECISION);
                $direction = self::PROCESSES[$e['process']][3];
                $add($e['process'], $qty, $e['at'], [
                    $e['link'] => $e['id'],
                    $e['type'] => $qty * $direction,
                    'purchasePrice' => null === $e['pp'] ? null : (float) $e['pp'],
                    'salesPrice' => null === $e['sp'] ? null : (float) $e['sp'],
                ]);
            }
            $remaining = round((float) $stock['remainingQuantity'], self::PRECISION);
            $gap = round($remaining - $running, self::PRECISION);
            if (0.0 !== $gap) {
                $add(self::RECONCILE, $gap, date('Y-m-d H:i:s'));
            }

            if (!$rows) {
                return ['status' => 'empty', 'rows' => 0, 'events' => 0, 'gap' => 0.0, 'closing' => $remaining];
            }
            if ($write) {
                $this->insertRows($rows);
            }

            return ['status' => $write ? 'written' : 'dry-run', 'rows' => count($rows), 'events' => count($events), 'gap' => $gap, 'closing' => $running];
        };

        return $write ? $conn->transactional(fn () => $run()) : $run();
    }

    /** The date, or null when it is empty or a MySQL zero date (0000-00-00 ...). */
    private static function realDate(?string $date): ?string
    {
        return null === $date || '' === $date || str_starts_with($date, '0000') ? null : $date;
    }

    /** @param list<array<string, mixed>> $rows */
    private function insertRows(array $rows): void
    {
        $conn = $this->getEntityManager()->getConnection();
        $columns = ['medicineConfig_id', 'item_id', 'process', 'opening', 'openingQuantity', 'quantity', 'closingQuantity', 'created',
            'purchaseItem_id', 'salesItem_id', 'salesReturnItem_id', 'purchaseReturnItem_id', 'damageItem_id', 'adjustmentItem_id',
            'purchaseQuantity', 'salesQuantity', 'salesReturnQuantity', 'purchaseReturnQuantity', 'damageQuantity', 'adjustmentQuantity',
            'purchasePrice', 'salesPrice'];
        $tuple = '(' . implode(',', array_fill(0, count($columns), '?')) . ')';

        foreach (array_chunk($rows, self::BACKFILL_BATCH) as $chunk) {
            $params = [];
            foreach ($chunk as $row) {
                foreach ($columns as $column) {
                    $params[] = $row[$column] ?? (str_ends_with($column, 'Quantity') && !str_starts_with($column, 'opening') && !str_starts_with($column, 'closing') ? 0 : null);
                }
            }
            $conn->executeStatement(
                'INSERT INTO medicine_stock_history (' . implode(',', $columns) . ') VALUES ' . implode(',', array_fill(0, count($chunk), $tuple)),
                $params
            );
        }
    }

    /** Ledger types shown in the report's filter, in display order. */
    public const LEDGER_PROCESSES = [
        self::OPENING, self::PURCHASE, self::PURCHASE_RETURN, self::SALES,
        self::SALES_RETURN, self::DAMAGE, self::ADJUSTMENT, self::RECONCILE,
    ];

    /**
     * Step 4: the stock ledger of one medicine, oldest first (chain order).
     * Always scoped to the tenant. Filters: startDate / endDate (Y-m-d) and
     * process (one of LEDGER_PROCESSES). Rows are scalars, ready for the
     * paginator, with each source document's id and number for linking.
     */
    public function ledgerQuery(int $configId, int $stockId, array $filters): \Doctrine\ORM\QueryBuilder
    {
        $qb = $this->createQueryBuilder('e')
            ->select(
                'e.id', 'e.created', 'e.process', 'e.openingQuantity', 'e.quantity', 'e.closingQuantity', 'e.purchasePrice', 'e.salesPrice',
                's.id AS salesId', 's.invoice AS salesInvoice',
                'p.id AS purchaseId', 'p.invoice AS purchaseInvoice', 'p.grn AS purchaseGrn',
                'sri.id AS salesReturnId', 'sri.invoice AS salesReturnInvoice',
                'pr.id AS purchaseReturnId', 'pr.invoice AS purchaseReturnInvoice',
                'd.id AS damageId', 'a.id AS adjustmentId', 'a.mode AS adjustmentMode', 'u.username AS createdBy'
            )
            ->leftJoin('e.salesItem', 'si')->leftJoin('si.medicineSales', 's')
            ->leftJoin('e.purchaseItem', 'pi')->leftJoin('pi.medicinePurchase', 'p')
            ->leftJoin('e.salesReturnItem', 'sr')->leftJoin('sr.medicineSalesReturnInvoice', 'sri')
            ->leftJoin('e.purchaseReturnItem', 'pri')->leftJoin('pri.medicinePurchaseReturn', 'pr')
            ->leftJoin('e.damageItem', 'd')
            ->leftJoin('e.adjustmentItem', 'a')
            ->leftJoin('e.createdBy', 'u')
            ->orderBy('e.id', 'ASC');
        $this->applyLedgerFilters($qb, $configId, $stockId, $filters, true);

        return $qb;
    }

    /**
     * Totals for the report header over the same filters: opening stock at the
     * start of the period, stock in, stock out, closing stock at its end. The
     * type filter narrows in/out only; opening and closing are the medicine's.
     *
     * @return array{opening: float, in: float, out: float, closing: float, rows: int}
     */
    public function ledgerSummary(int $configId, int $stockId, array $filters): array
    {
        $totals = $this->createQueryBuilder('e')
            ->select('COUNT(e.id) AS rows', 'COALESCE(SUM(CASE WHEN e.quantity > 0 THEN e.quantity ELSE 0 END), 0) AS stockIn',
                'COALESCE(SUM(CASE WHEN e.quantity < 0 THEN -e.quantity ELSE 0 END), 0) AS stockOut');
        $this->applyLedgerFilters($totals, $configId, $stockId, $filters, true);
        $t = $totals->getQuery()->getSingleResult();

        // opening / closing follow the whole chain, ignoring the type filter
        $edge = function (string $dir) use ($configId, $stockId, $filters): ?array {
            $qb = $this->createQueryBuilder('e')->select('e.openingQuantity', 'e.closingQuantity')
                ->orderBy('e.id', $dir)->setMaxResults(1);
            $this->applyLedgerFilters($qb, $configId, $stockId, $filters, false);

            return $qb->getQuery()->getOneOrNullResult();
        };
        $first = $edge('ASC');
        $last = $edge('DESC');

        return [
            'opening' => (float) ($first['openingQuantity'] ?? $last['closingQuantity'] ?? 0),
            'in' => (float) $t['stockIn'],
            'out' => (float) $t['stockOut'],
            'closing' => (float) ($last['closingQuantity'] ?? 0),
            'rows' => (int) $t['rows'],
        ];
    }

    private function applyLedgerFilters(\Doctrine\ORM\QueryBuilder $qb, int $configId, int $stockId, array $filters, bool $withProcess): void
    {
        $qb->andWhere('e.medicineConfig = :config')->setParameter('config', $configId)
            ->andWhere('e.item = :stock')->setParameter('stock', $stockId);

        $start = \DateTime::createFromFormat('!Y-m-d', (string) ($filters['startDate'] ?? ''));
        if ($start) {
            $qb->andWhere('e.created >= :start')->setParameter('start', $start);
        }
        $end = \DateTime::createFromFormat('!Y-m-d', (string) ($filters['endDate'] ?? ''));
        if ($end) {
            $qb->andWhere('e.created < :end')->setParameter('end', $end->modify('+1 day'));
        }
        $process = (string) ($filters['process'] ?? '');
        if ($withProcess && in_array($process, self::LEDGER_PROCESSES, true)) {
            $qb->andWhere('e.process = :process')->setParameter('process', $process);
        }
    }
}
