<?php

namespace App\Medicine\EventListener;

use App\Medicine\Entity\MedicineDamage;
use App\Medicine\Entity\MedicinePurchase;
use App\Medicine\Entity\MedicinePurchaseItem;
use App\Medicine\Entity\MedicinePurchaseReturnItem;
use App\Medicine\Entity\MedicineSalesItem;
use App\Medicine\Entity\MedicineSalesReturn;
use App\Medicine\Entity\MedicineStock;
use App\Medicine\Entity\MedicineStockAdjustment;
use App\Medicine\Entity\MedicineStockHistory;
use App\Medicine\Repository\MedicineStockHistoryRepository as History;
use Doctrine\ORM\Event\OnFlushEventArgs;

/**
 * Notes, on every flush, which stock lines were added, changed or deleted, so
 * that MedicineStockRepository::remainingQnt() can write their ledger rows in
 * the same transaction as the new stock total. See
 * docs/plans/medicine-stock-history.md (step 2).
 *
 * Nothing is written here: a line is only queued under its medicine. The
 * queue lives for the current request (PHP-FPM) and is emptied per medicine
 * when that medicine's stock is recalculated. Changes made with bulk DQL or
 * raw SQL never reach this listener; the writer covers them with a
 * "reconcile" row the next time the medicine's stock is recalculated.
 *
 * Transfer items are not tracked: they do not change remainingQuantity today.
 */
final class MedicineStockHistoryListener
{
    /** source line class => ledger process */
    private const LINES = [
        MedicinePurchaseItem::class => History::PURCHASE,
        MedicineSalesItem::class => History::SALES,
        MedicineSalesReturn::class => History::SALES_RETURN,
        MedicinePurchaseReturnItem::class => History::PURCHASE_RETURN,
        MedicineDamage::class => History::DAMAGE,
        MedicineStockAdjustment::class => History::ADJUSTMENT,
    ];

    /** @var array<int, array<int, array{0: string, 1: object}>> stock object id => [process, line] */
    private static array $lines = [];

    /** @var array<int, array<int, array{0: string, 1: float}>> stock object id => [process, net already in the ledger] */
    private static array $reversals = [];

    public function onFlush(OnFlushEventArgs $args): void
    {
        $em = $args->getObjectManager();
        $uow = $em->getUnitOfWork();

        foreach ([...$uow->getScheduledEntityInsertions(), ...$uow->getScheduledEntityUpdates()] as $entity) {
            if ($entity instanceof MedicinePurchase) {
                // approving or reversing a purchase changes whether its lines count
                if (isset($uow->getEntityChangeSet($entity)['process'])) {
                    foreach ($entity->getMedicinePurchaseItems() ?? [] as $item) {
                        self::queue(History::PURCHASE, $item);
                    }
                }
                continue;
            }
            if (null !== $process = self::processOf($entity)) {
                self::queue($process, $entity);
            }
        }

        $history = null;
        foreach ($uow->getScheduledEntityDeletions() as $entity) {
            $process = self::processOf($entity);
            $stock = null !== $process ? $entity->getMedicineStock() : null;
            if (!$stock instanceof MedicineStock || null === $entity->getId()) {
                continue;
            }
            // read now: after the delete, the database sets the ledger link to NULL
            $history ??= $em->getRepository(MedicineStockHistory::class);
            $net = $history->recordedNet($entity, $process);
            if (0.0 !== $net) {
                self::$reversals[spl_object_id($stock)][] = [$process, $net];
            }
            unset(self::$lines[spl_object_id($stock)][spl_object_id($entity)]);
        }
    }

    /**
     * Hand over, and clear, everything queued for one medicine.
     *
     * @return array{0: array<int, array{0: string, 1: object}>, 1: array<int, array{0: string, 1: float}>}
     */
    public static function take(MedicineStock $stock): array
    {
        $id = spl_object_id($stock);
        $taken = [self::$lines[$id] ?? [], self::$reversals[$id] ?? []];
        unset(self::$lines[$id], self::$reversals[$id]);

        return $taken;
    }

    /** Empty the whole queue (tests, long-running workers). */
    public static function reset(): void
    {
        self::$lines = [];
        self::$reversals = [];
    }

    private static function processOf(object $entity): ?string
    {
        foreach (self::LINES as $class => $process) {
            if ($entity instanceof $class) {
                return $process;
            }
        }

        return null;
    }

    private static function queue(string $process, object $line): void
    {
        $stock = $line->getMedicineStock();
        if (!$stock instanceof MedicineStock) {
            return;
        }
        // keyed by object, so a medicine created in the same flush is tracked too;
        // one entry per line, however often it is flushed
        self::$lines[spl_object_id($stock)][spl_object_id($line)] = [$process, $line];
    }
}
