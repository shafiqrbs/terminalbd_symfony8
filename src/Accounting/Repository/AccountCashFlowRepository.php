<?php

namespace App\Accounting\Repository;

use Doctrine\DBAL\ArrayParameterType;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityRepository;

/**
 * Writer and reader of the AccountCashFlow ledger (account_cash_flow).
 * See docs/plans/account-cash-flow.md for the decisions behind it.
 *
 * Every ledger row comes from one AccountCash row. A ledger is
 * (store, ledgerKey); see App\Accounting\Entity\AccountCashFlow for the keys.
 *
 * Writing is idempotent: syncSources() compares what each AccountCash row
 * should contribute to each ledger with what the ledger already holds for it,
 * and writes only the difference (entry, adjust or reversal). Calling it twice
 * writes nothing the second time, so no transaction is recorded twice.
 *
 * Before appending to a ledger the writer locks its account_cash_flow_balance
 * row (FOR UPDATE on a unique key: one record lock). A ledger touched for the
 * first time is replayed from its whole AccountCash history, so every ledger
 * starts at 0 and opening = previous closing all the way through.
 *
 * All SQL is DBAL with bound parameters. It runs inside the caller's
 * transaction when there is one (the Doctrine flush that wrote AccountCash).
 */
class AccountCashFlowRepository extends EntityRepository
{
    public const ENTRY = 'entry';
    public const ADJUST = 'adjust';
    public const REVERSAL = 'reversal';

    /** Ledger key of an AccountCash row (alias ac), see AccountCashFlow; in the ledger table's collation */
    private const KEY_SQL = "CONVERT((CASE
        WHEN ac.transactionMethod_id = 1 THEN '1'
        WHEN ac.transactionMethod_id = 2 THEN CONCAT('2:', COALESCE(ac.accountBank_id, 0))
        WHEN ac.transactionMethod_id = 3 THEN (CASE
            WHEN ac.accountMobileBank_id IS NOT NULL THEN CONCAT('3:m', ac.accountMobileBank_id)
            WHEN ac.accountBank_id IS NOT NULL THEN CONCAT('3:b', ac.accountBank_id)
            ELSE '3:0' END)
        WHEN ac.transactionMethod_id IS NULL THEN '0'
        ELSE CAST(ac.transactionMethod_id AS CHAR) END) USING utf8mb4) COLLATE utf8mb4_unicode_ci";

    /**
     * Everything a ledger row needs from its AccountCash row, contra account
     * included. :cashAccount is the store's default Cash account (or NULL).
     * Append the WHERE clause.
     */
    private const SOURCE_SQL = "SELECT
        ac.id, ac.globalOption_id AS store, %KEY% AS ledgerKey,
        ac.transactionMethod_id AS method,
        (CASE WHEN ac.transactionMethod_id = 1 THEN :cashAccount
              WHEN ac.transactionMethod_id = 2 THEN ac.accountBank_id
              WHEN ac.transactionMethod_id = 3 AND ac.accountMobileBank_id IS NULL THEN ac.accountBank_id
              ELSE NULL END) AS bank,
        (CASE WHEN ac.transactionMethod_id = 3 THEN ac.accountMobileBank_id ELSE NULL END) AS mobile,
        ac.processHead,
        (CASE WHEN ac.processHead = 'Expenditure' THEN 'Expense'
              WHEN ac.processHead = 'Journal' AND j.journalSource LIKE 'Sales-Return-%' THEN 'SalesReturn'
              ELSE ac.processHead END) AS transactionType,
        COALESCE(ac.debit, 0) AS debit, COALESCE(ac.credit, 0) AS credit,
        COALESCE(ac.debit, 0) - COALESCE(ac.credit, 0) AS net,
        (CASE WHEN s.id IS NOT NULL OR sr.id IS NOT NULL THEN 'customer'
              WHEN p.id IS NOT NULL OR pr.id IS NOT NULL THEN 'vendor'
              WHEN ec.id IS NOT NULL THEN 'expense'
              WHEN eh.id IS NOT NULL THEN 'head'
              WHEN btb.id IS NOT NULL THEN 'bank'
              WHEN btm.id IS NOT NULL THEN 'mobile'
              WHEN btt.id IS NOT NULL THEN 'method'
              WHEN jc.id IS NOT NULL THEN 'customer'
              WHEN jh.id IS NOT NULL THEN 'head' END) AS contraType,
        (CASE WHEN s.id IS NOT NULL THEN s.customer_id
              WHEN sr.id IS NOT NULL THEN sr.customer_id
              WHEN p.id IS NOT NULL THEN COALESCE(p.medicineVendor_id, p.accountVendor_id, p.vendor_id, p.hmsVendor_id)
              WHEN pr.id IS NOT NULL THEN pr.vendor_id
              WHEN ec.id IS NOT NULL THEN ec.id
              WHEN eh.id IS NOT NULL THEN eh.id
              WHEN btb.id IS NOT NULL THEN btb.id
              WHEN btm.id IS NOT NULL THEN btm.id
              WHEN btt.id IS NOT NULL THEN btt.id
              WHEN jc.id IS NOT NULL THEN jc.id
              WHEN jh.id IS NOT NULL THEN jh.id END) AS contraId,
        LEFT(CASE WHEN s.id IS NOT NULL THEN sc.name
              WHEN sr.id IS NOT NULL THEN rc.name
              WHEN p.id IS NOT NULL THEN COALESCE(NULLIF(mv.companyName, ''), NULLIF(av.companyName, ''), NULLIF(sv.companyName, ''), NULLIF(hv.companyName, ''), NULLIF(p.companyName, ''), mv.name, av.name, sv.name, hv.name)
              WHEN pr.id IS NOT NULL THEN COALESCE(NULLIF(prv.companyName, ''), prv.name)
              WHEN ec.id IS NOT NULL THEN ec.name
              WHEN eh.id IS NOT NULL THEN eh.name
              WHEN btb.id IS NOT NULL THEN btb.name
              WHEN btm.id IS NOT NULL THEN btm.name
              WHEN btt.id IS NOT NULL THEN btt.name
              WHEN jc.id IS NOT NULL THEN jc.name
              WHEN jh.id IS NOT NULL THEN jh.name END, 255) AS contraName,
        ac.accountRefNo,
        (CASE WHEN YEAR(ac.created) < 1000 THEN NULL ELSE ac.created END) AS transactionDate,
        ac.createdBy_id AS createdBy
    FROM AccountCash ac
    LEFT JOIN account_sales s ON s.id = ac.accountSales_id
    LEFT JOIN Customer sc ON sc.id = s.customer_id
    LEFT JOIN account_sales_return sr ON sr.id = ac.accountSalesReturn_id
    LEFT JOIN Customer rc ON rc.id = sr.customer_id
    LEFT JOIN account_purchase p ON p.id = ac.accountPurchase_id
    LEFT JOIN medicine_vendor mv ON mv.id = p.medicineVendor_id
    LEFT JOIN account_vendor av ON av.id = p.accountVendor_id
    LEFT JOIN supplier sv ON sv.id = p.vendor_id
    LEFT JOIN hms_vendor hv ON hv.id = p.hmsVendor_id
    LEFT JOIN account_purchase_return pr ON pr.id = ac.accountPurchaseReturn_id
    LEFT JOIN supplier prv ON prv.id = pr.vendor_id
    LEFT JOIN Expenditure ex ON ex.id = ac.expenditure_id
    LEFT JOIN expenseCategory ec ON ec.id = ex.expenseCategory_id
    LEFT JOIN account_head eh ON eh.id = ex.accountHead_id AND ex.expenseCategory_id IS NULL
    LEFT JOIN account_balance_transfer bt ON bt.id = ac.balanceTransfer_id
    LEFT JOIN account_bank btb ON btb.id = IF(COALESCE(ac.debit, 0) > 0, bt.fromAccountBank_id, bt.toAccountBank_id)
    LEFT JOIN account_mobile_bank btm ON btm.id = IF(COALESCE(ac.debit, 0) > 0, bt.fromAccountMobileBank_id, bt.toAccountMobileBank_id)
    LEFT JOIN TransactionMethod btt ON btt.id = IF(COALESCE(ac.debit, 0) > 0, bt.fromTransactionMethod_id, bt.toTransactionMethod_id)
    LEFT JOIN account_journal j ON j.id = ac.accountJournal_id
    LEFT JOIN medicine_sales_return_invoice msri ON j.journalSource LIKE 'Sales-Return-Invoice%'
        AND msri.id = CAST(SUBSTRING(j.journalSource, 21) AS UNSIGNED)
    LEFT JOIN medicine_sales ms ON j.journalSource LIKE 'Sales-Return-%' AND j.journalSource NOT LIKE 'Sales-Return-Invoice%'
        AND ms.id = CAST(SUBSTRING(j.journalSource, 14) AS UNSIGNED)
    LEFT JOIN Customer jc ON jc.id = COALESCE(msri.customer_id, ms.customer_id)
    LEFT JOIN account_head jh ON jc.id IS NULL
        AND jh.id = IF(COALESCE(ac.debit, 0) > 0, j.accountHeadCredit_id, j.accountHeadDebit_id)";

    private const COLUMNS = ['globalOption_id', 'ledgerKey', 'transactionMethod_id', 'accountBank_id',
        'accountMobileBank_id', 'accountCashId', 'processHead', 'transactionType', 'entryType',
        'openingAmount', 'debit', 'credit', 'closingAmount', 'contraType', 'contraId', 'contraName',
        'accountRefNo', 'transactionDate', 'created', 'createdBy_id'];

    /** @var array<int, ?int> store => default Cash account id, per request */
    private array $cashAccounts = [];

    // ---------------------------------------------------------------- writing

    /**
     * Bring the ledger in line with these AccountCash rows: new rows get an
     * entry, changed rows an adjustment, deleted rows a reversal, and rows
     * that already match get nothing.
     *
     * @param int[] $ids     AccountCash ids (existing or deleted)
     * @param int[] $exclude AccountCash ids that will be synced by a later call in
     *                       the same transaction: left out if a ledger is replayed now
     *
     * @return int ledger rows written
     */
    public function syncSources(array $ids, array $exclude = []): int
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids) {
            return 0;
        }
        $conn = $this->conn();

        $sources = [];
        foreach ($this->fetchSources($conn, 'ac.id IN (:ids)', ['ids' => $ids], ['ids' => ArrayParameterType::INTEGER]) as $row) {
            $sources[(int) $row['id']] = $row;
        }

        // what the ledger already holds, per source and ledger
        $recorded = [];
        $rows = $conn->fetchAllAssociative(
            'SELECT f.* FROM account_cash_flow f WHERE f.accountCashId IN (:ids) ORDER BY f.id',
            ['ids' => $ids], ['ids' => ArrayParameterType::INTEGER]
        );
        foreach ($rows as $row) {
            $r = &$recorded[(int) $row['accountCashId']][$row['ledgerKey']];
            $r['net'] = round(($r['net'] ?? 0) + $row['debit'] - $row['credit'], 2);
            $r['last'] = $row;
            unset($r);
        }

        // plan the writes, grouped by ledger
        $plan = [];
        foreach ($ids as $id) {
            $source = $sources[$id] ?? null;
            $want = [];
            if (null !== $source && 0.0 !== round((float) $source['net'], 2)) {
                $want[$source['ledgerKey']] = round((float) $source['net'], 2);
            }
            $have = $recorded[$id] ?? [];
            foreach (array_unique([...array_keys($want), ...array_keys($have)]) as $key) {
                $key = (string) $key;
                $delta = round(($want[$key] ?? 0) - ($have[$key]['net'] ?? 0), 2);
                if (0.0 === $delta) {
                    continue;
                }
                if (!isset($have[$key]) && null !== $source && $key === $source['ledgerKey']) {
                    // first time: keep debit and credit as the source has them
                    $row = $this->rowFromSource($source, self::ENTRY);
                } else {
                    $base = (null !== $source && $key === $source['ledgerKey'])
                        ? $this->rowFromSource($source, self::ADJUST)
                        : $this->rowFromRecorded($have[$key]['last'], null === $source ? self::REVERSAL : self::ADJUST);
                    $row = $base;
                    $row['debit'] = $delta > 0 ? $delta : 0;
                    $row['credit'] = $delta < 0 ? -$delta : 0;
                }
                $store = (int) ($source['store'] ?? $have[$key]['last']['globalOption_id']);
                $plan[$store.'|'.$key][] = $row;
            }
        }
        if (!$plan) {
            return 0;
        }

        // lock ledgers in a fixed order, so two writers can't wait on each other
        ksort($plan, SORT_STRING);
        $written = 0;
        $exclude = array_values(array_unique(array_merge($ids, array_map('intval', $exclude))));
        foreach ($plan as $ledger => $rows) {
            [$store, $key] = explode('|', $ledger, 2);
            $head = $this->lockLedger($conn, (int) $store, $key, $exclude);
            $closing = $head['closing'];
            $last = $head['lastFlowId'];
            foreach ($rows as $row) {
                $row['openingAmount'] = $closing;
                $closing = round($closing + $row['debit'] - $row['credit'], 2);
                $row['closingAmount'] = $closing;
                $conn->insert('account_cash_flow', $row);
                $last = (int) $conn->lastInsertId();
                ++$written;
            }
            $conn->executeStatement(
                'UPDATE account_cash_flow_balance SET closingAmount = :closing, lastFlowId = :last, updated = NOW() WHERE id = :id',
                ['closing' => $closing, 'last' => $last, 'id' => $head['id']]
            );
        }

        return $written;
    }

    /**
     * Run a DQL "DELETE App\Accounting\Entity\AccountCash e WHERE ..." and
     * reverse the deleted rows in the ledger, in one transaction. Bulk DQL
     * deletes bypass Doctrine events, so the callers that delete AccountCash
     * rows this way go through here.
     */
    public function deleteCash(string $dql): int
    {
        $em = $this->getEntityManager();
        if (!preg_match('/^\s*DELETE\s+(\S+)\s+(\w+)\s+(WHERE\s.*)$/is', $dql, $m)) {
            throw new \InvalidArgumentException('deleteCash() expects "DELETE <AccountCash class> <alias> WHERE ..."');
        }

        return $em->getConnection()->transactional(function () use ($em, $dql, $m): int {
            $ids = array_column($em->createQuery("SELECT {$m[2]}.id FROM {$m[1]} {$m[2]} {$m[3]}")->getScalarResult(), 'id');
            $deleted = $em->createQuery($dql)->execute();
            $this->syncSources($ids);

            return (int) $deleted;
        });
    }

    /**
     * Drop-in for $em->createQuery("DELETE App\Accounting\Entity\AccountCash e WHERE ...")
     * at the existing call sites: execute() runs deleteCash(), so the deleted
     * rows are reversed in the ledger.
     */
    public function deleteQuery(string $dql): object
    {
        return new class($this, $dql) {
            public function __construct(private readonly AccountCashFlowRepository $flow, private readonly string $dql)
            {
            }

            public function execute(): int
            {
                return $this->flow->deleteCash($this->dql);
            }
        };
    }

    /**
     * Accounting reset (AccountingConfigRepository) deletes every AccountCash
     * row of the store; the ledger of that store starts again from zero.
     */
    public function resetStore(int $store): void
    {
        $conn = $this->conn();
        $conn->executeStatement('DELETE FROM account_cash_flow WHERE globalOption_id = :store', ['store' => $store]);
        $conn->executeStatement('DELETE FROM account_cash_flow_balance WHERE globalOption_id = :store', ['store' => $store]);
    }

    /**
     * Lock a ledger's balance row and return its current closing. A ledger
     * seen for the first time is created and replayed from AccountCash.
     *
     * @return array{id: int, closing: float, lastFlowId: ?int}
     */
    private function lockLedger(Connection $conn, int $store, string $key, array $exclude): array
    {
        $sql = 'SELECT id, closingAmount, lastFlowId FROM account_cash_flow_balance WHERE globalOption_id = :store AND ledgerKey = :key FOR UPDATE';
        $head = $conn->fetchAssociative($sql, ['store' => $store, 'key' => $key]);
        if (false === $head) {
            $conn->executeStatement(
                'INSERT IGNORE INTO account_cash_flow_balance (globalOption_id, ledgerKey, closingAmount, lastFlowId, updated) VALUES (:store, :key, 0, NULL, NOW())',
                ['store' => $store, 'key' => $key]
            );
            $head = $conn->fetchAssociative($sql, ['store' => $store, 'key' => $key]);
        }
        if (null === $head['lastFlowId']) {
            $this->replay($conn, $store, [$key], $exclude);
            $head = $conn->fetchAssociative($sql, ['store' => $store, 'key' => $key]);
        }

        return ['id' => (int) $head['id'], 'closing' => round((float) $head['closingAmount'], 2), 'lastFlowId' => null === $head['lastFlowId'] ? null : (int) $head['lastFlowId']];
    }

    /**
     * Write the full history of ledgers that have no rows yet, in AccountCash
     * id order, with running opening/closing amounts, then set their balance
     * rows. The balance rows must exist and be locked by the caller.
     *
     * @param string[] $keys
     * @param int[]    $exclude AccountCash ids to leave for the caller
     *
     * @return int rows written
     */
    public function replay(Connection $conn, int $store, array $keys, array $exclude = []): int
    {
        $keys = array_values(array_filter($keys, fn ($k) => !$conn->fetchOne(
            'SELECT 1 FROM account_cash_flow WHERE globalOption_id = :store AND ledgerKey = :key LIMIT 1',
            ['store' => $store, 'key' => $k]
        )));
        if (!$keys) {
            return 0;
        }

        $where = 'ac.globalOption_id = :store AND '.self::KEY_SQL.' IN (:keys) AND (COALESCE(ac.debit, 0) - COALESCE(ac.credit, 0)) <> 0';
        $params = ['store' => $store, 'keys' => $keys, 'cashAccount' => $this->cashAccount($store)];
        $types = ['keys' => ArrayParameterType::STRING];
        if ($exclude) {
            $where .= ' AND ac.id NOT IN (:exclude)';
            $params['exclude'] = array_values($exclude);
            $types['exclude'] = ArrayParameterType::INTEGER;
        }
        $source = str_replace('%KEY%', self::KEY_SQL, self::SOURCE_SQL).' WHERE '.$where;

        $written = $conn->executeStatement(
            'INSERT INTO account_cash_flow ('.implode(', ', self::COLUMNS).')
            SELECT src.store, src.ledgerKey, src.method, src.bank, src.mobile, src.id, src.processHead, src.transactionType,
                   \''.self::ENTRY.'\', SUM(src.net) OVER w - src.net, src.debit, src.credit, SUM(src.net) OVER w,
                   src.contraType, src.contraId, src.contraName, src.accountRefNo, src.transactionDate, NOW(), src.createdBy
            FROM ('.$source.') src
            WINDOW w AS (PARTITION BY src.ledgerKey ORDER BY src.id ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW)
            ORDER BY src.ledgerKey, src.id',
            $params, $types
        );

        // balance rows: closing and id of each ledger's last row
        $conn->executeStatement(
            'UPDATE account_cash_flow_balance b
             JOIN (SELECT f.ledgerKey, MAX(f.id) AS lastId FROM account_cash_flow f
                   WHERE f.globalOption_id = :store AND f.ledgerKey IN (:keys) GROUP BY f.ledgerKey) l ON l.ledgerKey = b.ledgerKey
             JOIN account_cash_flow f ON f.id = l.lastId
             SET b.closingAmount = f.closingAmount, b.lastFlowId = f.id, b.updated = NOW()
             WHERE b.globalOption_id = :store',
            ['store' => $store, 'keys' => $keys], ['keys' => ArrayParameterType::STRING]
        );

        return (int) $written;
    }

    // -------------------------------------------------- backfill and reconcile

    /** Ledger keys present in a store's AccountCash, with row counts and net totals */
    public function sourceLedgers(int $store): array
    {
        return $this->conn()->fetchAllAssociative(
            'SELECT '.self::KEY_SQL.' AS ledgerKey, COUNT(*) AS n, SUM(COALESCE(ac.debit, 0) - COALESCE(ac.credit, 0)) AS net
             FROM AccountCash ac WHERE ac.globalOption_id = :store GROUP BY ledgerKey ORDER BY ledgerKey',
            ['store' => $store]
        );
    }

    /** Ledger keys that already have balance rows, with their closing */
    public function ledgerHeads(int $store): array
    {
        $out = [];
        foreach ($this->conn()->fetchAllAssociative(
            'SELECT ledgerKey, closingAmount, lastFlowId FROM account_cash_flow_balance WHERE globalOption_id = :store',
            ['store' => $store]
        ) as $row) {
            $out[$row['ledgerKey']] = $row;
        }

        return $out;
    }

    /**
     * Replay every ledger of a store that has no rows yet, in one transaction
     * per store. Ledgers that already have rows are left alone.
     *
     * @return array{ledgers: int, rows: int}
     */
    public function backfillStore(int $store): array
    {
        $conn = $this->conn();

        return $conn->transactional(function (Connection $conn) use ($store): array {
            $keys = array_column($this->sourceLedgers($store), 'ledgerKey');
            foreach ($keys as $key) {
                $conn->executeStatement(
                    'INSERT IGNORE INTO account_cash_flow_balance (globalOption_id, ledgerKey, closingAmount, lastFlowId, updated) VALUES (:store, :key, 0, NULL, NOW())',
                    ['store' => $store, 'key' => $key]
                );
            }
            $fresh = $conn->fetchFirstColumn(
                'SELECT ledgerKey FROM account_cash_flow_balance WHERE globalOption_id = :store AND lastFlowId IS NULL ORDER BY ledgerKey FOR UPDATE',
                ['store' => $store]
            );
            $rows = $fresh ? $this->replay($conn, $store, $fresh) : 0;

            return ['ledgers' => count($fresh), 'rows' => $rows];
        });
    }

    /**
     * AccountCash ids of a store whose ledger contribution differs from the
     * AccountCash row: changed or deleted outside Doctrine (bulk DQL, raw SQL,
     * database cascades, the legacy app). Only ledgers that exist are checked.
     *
     * @return int[]
     */
    public function driftedSources(int $store): array
    {
        return array_map('intval', $this->conn()->fetchFirstColumn(
            'SELECT x.id FROM (
                SELECT ac.id, '.self::KEY_SQL.' AS ledgerKey, COALESCE(ac.debit, 0) - COALESCE(ac.credit, 0) AS net
                FROM AccountCash ac WHERE ac.globalOption_id = :store
                UNION ALL
                SELECT f.accountCashId, f.ledgerKey, -(f.debit - f.credit)
                FROM account_cash_flow f WHERE f.globalOption_id = :store AND f.accountCashId IS NOT NULL
             ) x
             JOIN account_cash_flow_balance b ON b.globalOption_id = :store AND b.ledgerKey = x.ledgerKey AND b.lastFlowId IS NOT NULL
             GROUP BY x.id, x.ledgerKey HAVING ROUND(SUM(x.net), 2) <> 0
             ORDER BY x.id',
            ['store' => $store]
        ));
    }

    /**
     * Per ledger: closing in the balance row, the last ledger row, and the
     * AccountCash total. All three must be equal.
     */
    public function checkStore(int $store): array
    {
        $source = [];
        foreach ($this->sourceLedgers($store) as $row) {
            $source[$row['ledgerKey']] = round((float) $row['net'], 2);
        }
        $out = [];
        foreach ($this->conn()->fetchAllAssociative(
            'SELECT b.ledgerKey, b.closingAmount AS head, f.closingAmount AS lastRow,
                    (SELECT ROUND(SUM(x.debit - x.credit), 2) FROM account_cash_flow x WHERE x.globalOption_id = b.globalOption_id AND x.ledgerKey = b.ledgerKey) AS ledgerSum
             FROM account_cash_flow_balance b LEFT JOIN account_cash_flow f ON f.id = b.lastFlowId
             WHERE b.globalOption_id = :store ORDER BY b.ledgerKey',
            ['store' => $store]
        ) as $row) {
            $row['accountCash'] = $source[$row['ledgerKey']] ?? 0.0;
            // a ledger whose AccountCash rows all net to 0 has no rows, and that is fine
            $row['ok'] = round((float) $row['head'], 2) === round((float) ($row['lastRow'] ?? 0), 2)
                && round((float) $row['head'], 2) === round((float) ($row['ledgerSum'] ?? 0), 2)
                && round((float) $row['head'], 2) === $row['accountCash'];
            $out[] = $row;
        }

        return $out;
    }

    // ---------------------------------------------------------------- reading

    /**
     * Account- and sub-account-wise summary for a period: opening, debit,
     * credit and closing per ledger, plus totals per transaction method.
     */
    public function summary(int $store, array $filters): array
    {
        [$start, $end] = $this->period($filters);
        // opening = today's closing (balance row) minus every row dated from
        // the start on, so only rows from the start date are read
        // (IDX_ACF_STORE_DATE), not the whole history. Undated rows count as
        // opening, as before.
        $rows = $this->conn()->fetchAllAssociative(
            "SELECT b.ledgerKey,
                    ROUND(b.closingAmount - COALESCE(p.fromStart, 0), 2) AS opening,
                    ROUND(COALESCE(p.debit, 0), 2) AS debit,
                    ROUND(COALESCE(p.credit, 0), 2) AS credit,
                    ROUND(b.closingAmount - COALESCE(p.fromStart, 0) + COALESCE(p.netInPeriod, 0), 2) AS closing
             FROM account_cash_flow_balance b
             LEFT JOIN (
                 SELECT f.ledgerKey,
                        SUM(f.debit - f.credit) AS fromStart,
                        SUM(CASE WHEN f.transactionDate <= :end THEN f.debit - f.credit ELSE 0 END) AS netInPeriod,
                        SUM(CASE WHEN f.transactionDate <= :end AND (:type = '' OR f.transactionType = :type) THEN f.debit ELSE 0 END) AS debit,
                        SUM(CASE WHEN f.transactionDate <= :end AND (:type = '' OR f.transactionType = :type) THEN f.credit ELSE 0 END) AS credit
                 FROM account_cash_flow f
                 WHERE f.globalOption_id = :store AND f.transactionDate >= :start
                 GROUP BY f.ledgerKey
             ) p ON p.ledgerKey = b.ledgerKey
             WHERE b.globalOption_id = :store
               AND (b.lastFlowId IS NOT NULL OR p.ledgerKey IS NOT NULL)
               AND (b.closingAmount - COALESCE(p.fromStart, 0) <> 0 OR COALESCE(p.debit, 0) <> 0 OR COALESCE(p.credit, 0) <> 0
                    OR EXISTS (SELECT 1 FROM account_cash_flow x WHERE x.globalOption_id = :store AND x.ledgerKey = b.ledgerKey
                               AND (x.transactionDate IS NULL OR x.transactionDate <= :end)))
             ORDER BY b.ledgerKey",
            ['store' => $store, 'start' => $start, 'end' => $end, 'type' => (string) ($filters['type'] ?? '')]
        );
        $labels = $this->ledgerLabels($store);
        $methods = [];
        foreach ($rows as &$row) {
            // with a type filter, debit / credit count that type only; opening
            // and closing stay the account's balance
            $row['closing'] = round((float) $row['closing'], 2);
            $row += $labels[$row['ledgerKey']] ?? $this->labelFor($row['ledgerKey'], [], []);
            $m = &$methods[$row['methodName']];
            foreach (['opening', 'debit', 'credit', 'closing'] as $f) {
                $m[$f] = round(($m[$f] ?? 0) + $row[$f], 2);
            }
            unset($m);
        }
        unset($row);

        return ['ledgers' => $rows, 'methods' => $methods, 'start' => $start, 'end' => $end];
    }

    /**
     * One ledger over a period, in entry order: from its first row dated in
     * the period to its last one, including rows in between that carry an
     * earlier or later date (entered late, e.g. an offline sale synced later).
     * Opening is the first row's opening and closing the last row's closing,
     * so the figures add up with the rows shown. With a type filter, debit
     * and credit count that type only; opening and closing stay the
     * account's balance.
     *
     * @return array{firstId: ?int, lastId: ?int, opening: float, debit: float, credit: float, closing: float, rows: int, outside: int}
     */
    public function ledgerRange(int $store, string $key, array $filters): array
    {
        [$start, $end] = $this->period($filters);
        $conn = $this->conn();
        $ids = $conn->fetchAssociative(
            'SELECT MIN(id) AS firstId, MAX(id) AS lastId FROM account_cash_flow
             WHERE globalOption_id = :store AND ledgerKey = :key AND transactionDate >= :start AND transactionDate <= :end',
            ['store' => $store, 'key' => $key, 'start' => $start, 'end' => $end]
        );
        if (null === $ids['firstId']) {
            // nothing in the period: the balance carried through it
            $closing = (float) ($conn->fetchOne(
                'SELECT closingAmount FROM account_cash_flow WHERE globalOption_id = :store AND ledgerKey = :key
                 AND (transactionDate IS NULL OR transactionDate < :start) ORDER BY id DESC LIMIT 1',
                ['store' => $store, 'key' => $key, 'start' => $start]
            ) ?: 0);

            return ['firstId' => null, 'lastId' => null, 'opening' => $closing, 'debit' => 0.0, 'credit' => 0.0, 'closing' => $closing, 'rows' => 0, 'outside' => 0];
        }
        $r = $conn->fetchAssociative(
            'SELECT COUNT(*) AS rows_,
                    ROUND(SUM(CASE WHEN :type = \'\' OR transactionType = :type THEN debit ELSE 0 END), 2) AS debit,
                    ROUND(SUM(CASE WHEN :type = \'\' OR transactionType = :type THEN credit ELSE 0 END), 2) AS credit,
                    SUM(transactionDate IS NULL OR transactionDate < :start OR transactionDate > :end) AS outside,
                    MIN(CASE WHEN id = :first THEN openingAmount END) AS opening,
                    MAX(CASE WHEN id = :last THEN closingAmount END) AS closing
             FROM account_cash_flow WHERE globalOption_id = :store AND ledgerKey = :key AND id BETWEEN :first AND :last',
            ['store' => $store, 'key' => $key, 'start' => $start, 'end' => $end, 'first' => $ids['firstId'], 'last' => $ids['lastId'], 'type' => (string) ($filters['type'] ?? '')]
        );

        return [
            'firstId' => (int) $ids['firstId'], 'lastId' => (int) $ids['lastId'],
            'opening' => (float) $r['opening'], 'debit' => (float) $r['debit'], 'credit' => (float) $r['credit'],
            'closing' => (float) $r['closing'], 'rows' => (int) $r['rows_'], 'outside' => (int) $r['outside'],
        ];
    }

    /** The rows of ledgerRange(), for the paginator */
    public function ledgerQuery(int $store, string $key, array $range, array $filters): \Doctrine\ORM\QueryBuilder
    {
        $qb = $this->createQueryBuilder('f')
            ->where('f.globalOption = :store')->setParameter('store', $store)
            ->andWhere('f.ledgerKey = :key')->setParameter('key', $key)
            ->andWhere('f.id BETWEEN :first AND :last')
            ->setParameter('first', $range['firstId'] ?? 0)->setParameter('last', $range['lastId'] ?? -1)
            ->orderBy('f.id', 'ASC');
        if (!empty($filters['type'])) {
            $qb->andWhere('f.transactionType = :type')->setParameter('type', $filters['type']);
        }

        return $qb;
    }

    /** Labels of every ledger the store has: method name and sub-account name */
    /** True once a store's ledger has been built (backfilled) */
    public function hasLedger(int $store): bool
    {
        return (bool) $this->conn()->fetchOne('SELECT 1 FROM account_cash_flow_balance WHERE globalOption_id = :store LIMIT 1', ['store' => $store]);
    }

    /**
     * Cash Overview page (TransactionController::transactionCashOverviewAction)
     * from the ledger, in the shapes of the AccountCash methods it replaces
     * (transactionWiseOverview, transactionBankCashOverview,
     * transactionMobileBankCashOverview, transactionAccountHeadCashOverview),
     * so cashoverview.html.twig and its PDF stay as they are.
     *
     * Period: startDate / endDate (d-m-Y), default today, by transaction date.
     * Bank and mobile rows are keyed by ledger key; entries without an account
     * show as "Unassigned", so each table adds up to its method's total.
     */
    public function cashOverview(int $store, array $data): array
    {
        $today = date('d-m-Y');
        $summary = $this->summary($store, ['startDate' => $data['startDate'] ?? '' ?: $today, 'endDate' => $data['endDate'] ?? '' ?: $today]);
        [$start, $end] = [$summary['start'], $summary['end']];
        $conn = $this->conn();

        // cash table: one row per transaction method
        $methods = ['result' => [], 'openingBalance' => [], 'transactionBalances' => []];
        foreach ($conn->fetchAllAssociative('SELECT id, name FROM TransactionMethod ORDER BY id') as $m) {
            $methods['result'][] = ['transactionId' => (int) $m['id'], 'transactionName' => $m['name']];
            $methods['openingBalance'][(int) $m['id']] = 0;
            $methods['transactionBalances'][(int) $m['id']] = ['debit' => 0, 'credit' => 0];
        }

        // bank (method 2) and mobile (method 3) tables: one row per account
        $bank = ['result' => [], 'openingBalance' => [], 'transactionBankCash' => []];
        $mobile = ['result' => [], 'openingBalance' => [], 'transactionMobileCash' => []];
        $labels = $this->ledgerLabels($store);
        foreach ($conn->fetchAllAssociative('SELECT id FROM account_bank WHERE globalOption_id = :store AND method_id = 2 ORDER BY id', ['store' => $store]) as $b) {
            $this->overviewRow($bank, 'transactionBankCash', 'bankName', '2:'.$b['id'], $labels, null);
        }
        foreach ($conn->fetchAllAssociative('SELECT id FROM account_mobile_bank WHERE globalOption_id = :store ORDER BY id', ['store' => $store]) as $b) {
            $this->overviewRow($mobile, 'transactionMobileCash', 'mobileBankName', '3:m'.$b['id'], $labels, null);
        }

        foreach ($summary['ledgers'] as $row) {
            $method = (int) explode(':', $row['ledgerKey'])[0];
            if (isset($methods['openingBalance'][$method])) {
                $methods['openingBalance'][$method] = round($methods['openingBalance'][$method] + $row['opening'], 2);
                $methods['transactionBalances'][$method]['debit'] = round($methods['transactionBalances'][$method]['debit'] + $row['debit'], 2);
                $methods['transactionBalances'][$method]['credit'] = round($methods['transactionBalances'][$method]['credit'] + $row['credit'], 2);
            }
            if (2 === $method) {
                $this->overviewRow($bank, 'transactionBankCash', 'bankName', $row['ledgerKey'], $labels, $row);
            } elseif (3 === $method) {
                $this->overviewRow($mobile, 'transactionMobileCash', 'mobileBankName', $row['ledgerKey'], $labels, $row);
            }
        }
        // accounts with nothing at all up to this date stay listed (as before); empty Unassigned rows do not
        foreach ([[&$bank, 'transactionBankCash'], [&$mobile, 'transactionMobileCash']] as [&$table, $field]) {
            $table['result'] = array_values(array_filter($table['result'], fn ($r) => !$r['unassigned']
                || 0.0 !== (float) $table['openingBalance'][$r['accountId']] || 0.0 !== (float) $table[$field][$r['accountId']]['debit'] || 0.0 !== (float) $table[$field][$r['accountId']]['credit']));
            unset($table);
        }

        // account head table: debit / credit per process head in the period
        $heads = $conn->fetchAllAssociative(
            'SELECT COALESCE(f.processHead, \'\') AS name, ROUND(SUM(f.debit), 2) AS debit, ROUND(SUM(f.credit), 2) AS credit
             FROM account_cash_flow f
             WHERE f.globalOption_id = :store AND f.transactionDate >= :start AND f.transactionDate <= :end
             GROUP BY f.processHead HAVING debit <> 0 OR credit <> 0 ORDER BY f.processHead',
            ['store' => $store, 'start' => $start, 'end' => $end]
        );

        return ['methods' => $methods, 'bank' => $bank, 'mobile' => $mobile, 'heads' => $heads];
    }

    /**
     * Opening balance, debit and credit of some transaction methods over a
     * period (default today), from the ledger: the same figures as
     * AccountCashRepository::cashMedicineOverview(), for the dashboards.
     *
     * @param int[] $methods transaction method ids, e.g. [1] for Cash
     *
     * @return array{openingBalance: float, debit: float, credit: float}
     */
    public function methodBalance(int $store, array $methods, array $data): array
    {
        $today = date('d-m-Y');
        $summary = $this->summary($store, ['startDate' => ($data['startDate'] ?? '') ?: $today, 'endDate' => ($data['endDate'] ?? '') ?: $today]);
        $methods = array_map('intval', $methods);
        $out = ['openingBalance' => 0.0, 'debit' => 0.0, 'credit' => 0.0];
        foreach ($summary['ledgers'] as $row) {
            if (in_array((int) explode(':', $row['ledgerKey'])[0], $methods, true)) {
                $out['openingBalance'] += (float) $row['opening'];
                $out['debit'] += (float) $row['debit'];
                $out['credit'] += (float) $row['credit'];
            }
        }

        return array_map(fn ($v) => round($v, 2), $out);
    }

    /**
     * Net money paid out (credit - debit) for one transaction type over a
     * period (default today), every account: e.g. 'Expense' for the
     * dashboards' Expense card. Edited / deleted entries net out.
     */
    public function typePaid(int $store, string $type, array $data): float
    {
        $today = date('d-m-Y');
        [$start, $end] = $this->period(['startDate' => ($data['startDate'] ?? '') ?: $today, 'endDate' => ($data['endDate'] ?? '') ?: $today]);

        return round((float) $this->conn()->fetchOne(
            'SELECT COALESCE(SUM(f.credit - f.debit), 0) FROM account_cash_flow f
             WHERE f.globalOption_id = :store AND f.transactionType = :type AND f.transactionDate >= :start AND f.transactionDate <= :end',
            ['store' => $store, 'type' => $type, 'start' => $start, 'end' => $end]
        ), 2);
    }

    private function overviewRow(array &$table, string $field, string $nameField, string $key, array $labels, ?array $row): void
    {
        if (!isset($table['openingBalance'][$key])) {
            $label = $labels[$key] ?? $this->labelFor($key, [], []);
            $table['result'][] = ['accountId' => $key, $nameField => $label['accountName'], 'unassigned' => $label['unassigned']];
            $table['openingBalance'][$key] = 0;
            $table[$field][$key] = ['debit' => 0, 'credit' => 0];
        }
        if (null !== $row) {
            $table['openingBalance'][$key] = round($table['openingBalance'][$key] + $row['opening'], 2);
            $table[$field][$key]['debit'] = round($table[$field][$key]['debit'] + $row['debit'], 2);
            $table[$field][$key]['credit'] = round($table[$field][$key]['credit'] + $row['credit'], 2);
        }
    }

    public function ledgerLabels(int $store): array
    {
        $conn = $this->conn();
        $methods = [];
        foreach ($conn->fetchAllAssociative('SELECT id, name FROM TransactionMethod') as $m) {
            $methods[(int) $m['id']] = $m['name'];
        }
        $banks = [];
        foreach ($conn->fetchAllAssociative('SELECT id, name, accountNo FROM account_bank WHERE globalOption_id = :store', ['store' => $store]) as $b) {
            $banks['b'.$b['id']] = trim(preg_replace('/\s+/', ' ', (string) $b['name']));
        }
        foreach ($conn->fetchAllAssociative('SELECT id, name, mobile FROM account_mobile_bank WHERE globalOption_id = :store', ['store' => $store]) as $b) {
            // the stored name already starts with the number ("01886-454-401,Bkash")
            $banks['m'.$b['id']] = trim((string) $b['name']) ?: trim((string) $b['mobile']);
        }
        $cash = $this->cashAccount($store);

        $out = [];
        foreach ($conn->fetchFirstColumn('SELECT ledgerKey FROM account_cash_flow_balance WHERE globalOption_id = :store ORDER BY ledgerKey', ['store' => $store]) as $key) {
            $out[$key] = $this->labelFor($key, $methods, $banks, $cash);
        }

        return $out;
    }

    /** @return array{ledgerKey?: string, methodName: string, accountName: string, unassigned: bool} */
    private function labelFor(string $key, array $methods, array $banks, ?int $cash = null): array
    {
        [$method, $sub] = array_pad(explode(':', $key, 2), 2, null);
        $methodName = '0' === $method ? 'No method' : ($methods[(int) $method] ?? 'Method '.$method);
        if ('1' === $method) {
            return ['methodName' => $methodName, 'accountName' => null !== $cash ? ($banks['b'.$cash] ?? 'Cash') : 'Unassigned', 'unassigned' => null === $cash];
        }
        if (null === $sub) {
            return ['methodName' => $methodName, 'accountName' => $methodName, 'unassigned' => false];
        }
        if ('0' === $sub) {
            return ['methodName' => $methodName, 'accountName' => 'Unassigned', 'unassigned' => true];
        }
        // "2:49" bank 49, "3:m37" mobile 37, "3:b193" a mobile wallet kept in account_bank
        $ref = ctype_digit($sub) ? 'b'.$sub : $sub;
        $name = $banks[$ref] ?? null;

        return ['methodName' => $methodName, 'accountName' => $name ?? sprintf('%s account #%s (not in this store)', 'm' === $ref[0] ? 'Mobile' : 'Bank', substr($ref, 1)), 'unassigned' => false];
    }

    /** Transaction types present in a store's ledger, for the filter */
    public function transactionTypes(int $store): array
    {
        return $this->conn()->fetchFirstColumn(
            'SELECT DISTINCT transactionType FROM account_cash_flow WHERE globalOption_id = :store AND transactionType IS NOT NULL ORDER BY transactionType',
            ['store' => $store]
        );
    }

    // ---------------------------------------------------------------- helpers

    /** The store's default Cash account: account_bank with method 1 ticked Default */
    public function cashAccount(int $store): ?int
    {
        if (!array_key_exists($store, $this->cashAccounts)) {
            $id = $this->conn()->fetchOne(
                'SELECT id FROM account_bank WHERE globalOption_id = :store AND method_id = 1 AND isDefault = 1 ORDER BY id LIMIT 1',
                ['store' => $store]
            );
            $this->cashAccounts[$store] = false === $id ? null : (int) $id;
        }

        return $this->cashAccounts[$store];
    }

    private function fetchSources(Connection $conn, string $where, array $params, array $types = []): array
    {
        // the default Cash account differs per store: read the stores first
        $stores = $conn->fetchFirstColumn('SELECT DISTINCT ac.globalOption_id FROM AccountCash ac WHERE '.$where, $params, $types);
        $rows = [];
        foreach ($stores as $store) {
            $rows = [...$rows, ...$conn->fetchAllAssociative(
                str_replace('%KEY%', self::KEY_SQL, self::SOURCE_SQL).' WHERE '.$where.' AND ac.globalOption_id = :store',
                $params + ['cashAccount' => $this->cashAccount((int) $store), 'store' => (int) $store],
                $types
            )];
        }

        return $rows;
    }

    private function rowFromSource(array $s, string $entryType): array
    {
        return [
            'globalOption_id' => (int) $s['store'],
            'ledgerKey' => $s['ledgerKey'],
            'transactionMethod_id' => $s['method'],
            'accountBank_id' => $s['bank'],
            'accountMobileBank_id' => $s['mobile'],
            'accountCashId' => (int) $s['id'],
            'processHead' => $s['processHead'],
            'transactionType' => $s['transactionType'],
            'entryType' => $entryType,
            'openingAmount' => 0,
            'debit' => round((float) $s['debit'], 2),
            'credit' => round((float) $s['credit'], 2),
            'closingAmount' => 0,
            'contraType' => $s['contraType'],
            'contraId' => $s['contraId'],
            'contraName' => $s['contraName'],
            'accountRefNo' => $s['accountRefNo'],
            'transactionDate' => $s['transactionDate'],
            'created' => date('Y-m-d H:i:s'),
            'createdBy_id' => $s['createdBy'],
        ];
    }

    private function rowFromRecorded(array $r, string $entryType): array
    {
        $row = array_intersect_key($r, array_flip(self::COLUMNS));
        $row['entryType'] = $entryType;
        $row['created'] = date('Y-m-d H:i:s');

        return $row;
    }

    /** @return array{0: string, 1: string} period start and end, default: this month */
    public function period(array $filters): array
    {
        // Y-m-d from <input type="date">, d-m-Y as the other cash pages use
        $parse = fn ($v) => empty($v) ? false
            : (\DateTime::createFromFormat('!Y-m-d', (string) $v) ?: \DateTime::createFromFormat('!d-m-Y', (string) $v));
        $start = $parse($filters['startDate'] ?? '');
        $end = $parse($filters['endDate'] ?? '');
        $start = $start ?: new \DateTime('first day of this month');
        $end = $end ?: new \DateTime();

        return [$start->format('Y-m-d 00:00:00'), $end->format('Y-m-d 23:59:59')];
    }

    private function conn(): Connection
    {
        return $this->getEntityManager()->getConnection();
    }
}
