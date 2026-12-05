-- NOTE: for server deployment use docs/sql/live-database-updates.sql, which
-- holds every live database change in order (this script is its step 2 and 5).
-- =============================================================================
-- Cash Flow Ledger (account_cash_flow): live database script
-- -----------------------------------------------------------------------------
-- Plain-SQL version of
--   1. migration Version20261205120000 (creates the two tables)
--   2. bin/console app:accounting:cash-flow --store=ID --execute   (backfill)
--   3. bin/console app:accounting:cash-flow --store=ID --check     (check)
-- Use it where the console cannot be run. Both give the same rows.
--
-- Plan: docs/plans/account-cash-flow.md
-- MySQL 8.0+ (window functions). Run at a quiet time: step 3 locks the
-- store's ledger while it writes.
--
-- Order on live:
--   * deploy the code first, or right after step 1: once the tables exist,
--     the app keeps the ledger up to date on every cash entry;
--   * step 1 once, steps 2-4 per store (SET @store), or step 5 for all stores.
-- Re-running is safe: ledgers that already have rows are never rewritten.
-- =============================================================================


-- 1. Tables (once) -------------------------------------------------------------
CREATE TABLE IF NOT EXISTS account_cash_flow (
    id INT AUTO_INCREMENT NOT NULL,
    ledgerKey VARCHAR(30) NOT NULL,
    accountCashId INT DEFAULT NULL,
    processHead VARCHAR(50) DEFAULT NULL,
    transactionType VARCHAR(50) DEFAULT NULL,
    entryType VARCHAR(20) NOT NULL,
    openingAmount NUMERIC(16, 2) NOT NULL,
    debit NUMERIC(16, 2) NOT NULL,
    credit NUMERIC(16, 2) NOT NULL,
    closingAmount NUMERIC(16, 2) NOT NULL,
    contraType VARCHAR(20) DEFAULT NULL,
    contraId INT DEFAULT NULL,
    contraName VARCHAR(255) DEFAULT NULL,
    accountRefNo VARCHAR(50) DEFAULT NULL,
    transactionDate DATETIME DEFAULT NULL,
    created DATETIME NOT NULL,
    globalOption_id INT DEFAULT NULL,
    transactionMethod_id INT DEFAULT NULL,
    accountBank_id INT DEFAULT NULL,
    accountMobileBank_id INT DEFAULT NULL,
    createdBy_id INT DEFAULT NULL,
    INDEX IDX_4D3CC746DC938C82 (globalOption_id),
    INDEX IDX_4D3CC746FBCBD7CC (transactionMethod_id),
    INDEX IDX_4D3CC74672EB2D (accountBank_id),
    INDEX IDX_4D3CC746289FF14E (accountMobileBank_id),
    INDEX IDX_4D3CC7463174800F (createdBy_id),
    INDEX IDX_ACF_LEDGER (globalOption_id, ledgerKey, id),
    INDEX IDX_ACF_LEDGER_DATE (globalOption_id, ledgerKey, transactionDate),
    INDEX IDX_ACF_SOURCE (accountCashId),
    INDEX IDX_ACF_STORE_DATE (globalOption_id, transactionDate),
    PRIMARY KEY (id),
    CONSTRAINT FK_4D3CC746DC938C82 FOREIGN KEY (globalOption_id) REFERENCES GlobalOption (id) ON DELETE CASCADE,
    CONSTRAINT FK_4D3CC746FBCBD7CC FOREIGN KEY (transactionMethod_id) REFERENCES TransactionMethod (id) ON DELETE SET NULL,
    CONSTRAINT FK_4D3CC74672EB2D FOREIGN KEY (accountBank_id) REFERENCES account_bank (id) ON DELETE SET NULL,
    CONSTRAINT FK_4D3CC746289FF14E FOREIGN KEY (accountMobileBank_id) REFERENCES account_mobile_bank (id) ON DELETE SET NULL,
    CONSTRAINT FK_4D3CC7463174800F FOREIGN KEY (createdBy_id) REFERENCES fos_user (id) ON DELETE SET NULL
) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS account_cash_flow_balance (
    id INT AUTO_INCREMENT NOT NULL,
    ledgerKey VARCHAR(30) NOT NULL,
    closingAmount NUMERIC(16, 2) NOT NULL,
    lastFlowId INT DEFAULT NULL,
    updated DATETIME DEFAULT NULL,
    globalOption_id INT DEFAULT NULL,
    INDEX IDX_ED2FCFC2DC938C82 (globalOption_id),
    UNIQUE INDEX UNIQ_ACFB_LEDGER (globalOption_id, ledgerKey),
    PRIMARY KEY (id),
    CONSTRAINT FK_ED2FCFC2DC938C82 FOREIGN KEY (globalOption_id) REFERENCES GlobalOption (id) ON DELETE CASCADE
) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB;

-- mark the migration as run, so doctrine:migrations:migrate skips it later
INSERT IGNORE INTO doctrine_migration_versions (version, executed_at, execution_time)
VALUES ('DoctrineMigrations\\Version20261205120000', NOW(), 0);


-- Store to work on (steps 2-4) ---------------------------------------------------
SET @store = 154;
-- the store's default Cash account: Cash rows are filed under it (NULL = Unassigned)
SET @cash = (SELECT id FROM account_bank
             WHERE globalOption_id = @store AND method_id = 1 AND isDefault = 1
             ORDER BY id LIMIT 1);


-- 2. Preview (read-only): ledgers and rows that step 3 would write ---------------
SELECT k.ledgerKey, k.n AS accountcash_rows, k.net AS closing,
       IF(EXISTS (SELECT 1 FROM account_cash_flow f
                  WHERE f.globalOption_id = @store AND f.ledgerKey = k.ledgerKey), 'has rows: skipped', 'to backfill') AS status
FROM (
    SELECT CONVERT((CASE
               WHEN ac.transactionMethod_id = 1 THEN '1'
               WHEN ac.transactionMethod_id = 2 THEN CONCAT('2:', COALESCE(ac.accountBank_id, 0))
               WHEN ac.transactionMethod_id = 3 THEN (CASE
                   WHEN ac.accountMobileBank_id IS NOT NULL THEN CONCAT('3:m', ac.accountMobileBank_id)
                   WHEN ac.accountBank_id IS NOT NULL THEN CONCAT('3:b', ac.accountBank_id)
                   ELSE '3:0' END)
               WHEN ac.transactionMethod_id IS NULL THEN '0'
               ELSE CAST(ac.transactionMethod_id AS CHAR) END) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ledgerKey,
           COUNT(*) AS n,
           ROUND(SUM(COALESCE(ac.debit, 0) - COALESCE(ac.credit, 0)), 2) AS net
    FROM AccountCash ac
    WHERE ac.globalOption_id = @store
    GROUP BY ledgerKey
) k
ORDER BY k.ledgerKey;


-- 3. Backfill one store -------------------------------------------------------------
START TRANSACTION;

-- 3a. a balance row per ledger (also the ledger's lock)
INSERT IGNORE INTO account_cash_flow_balance (globalOption_id, ledgerKey, closingAmount, lastFlowId, updated)
SELECT DISTINCT @store,
       CONVERT((CASE
           WHEN ac.transactionMethod_id = 1 THEN '1'
           WHEN ac.transactionMethod_id = 2 THEN CONCAT('2:', COALESCE(ac.accountBank_id, 0))
           WHEN ac.transactionMethod_id = 3 THEN (CASE
               WHEN ac.accountMobileBank_id IS NOT NULL THEN CONCAT('3:m', ac.accountMobileBank_id)
               WHEN ac.accountBank_id IS NOT NULL THEN CONCAT('3:b', ac.accountBank_id)
               ELSE '3:0' END)
           WHEN ac.transactionMethod_id IS NULL THEN '0'
           ELSE CAST(ac.transactionMethod_id AS CHAR) END) USING utf8mb4) COLLATE utf8mb4_unicode_ci,
       0, NULL, NOW()
FROM AccountCash ac
WHERE ac.globalOption_id = @store;

-- 3b. lock the ledgers that have no rows yet; only these are written
DROP TEMPORARY TABLE IF EXISTS tmp_acf_fresh;
CREATE TEMPORARY TABLE tmp_acf_fresh (ledgerKey VARCHAR(30) COLLATE utf8mb4_unicode_ci PRIMARY KEY);
INSERT INTO tmp_acf_fresh (ledgerKey)
SELECT b.ledgerKey FROM account_cash_flow_balance b
WHERE b.globalOption_id = @store AND b.lastFlowId IS NULL
  AND NOT EXISTS (SELECT 1 FROM account_cash_flow f WHERE f.globalOption_id = @store AND f.ledgerKey = b.ledgerKey)
ORDER BY b.ledgerKey
FOR UPDATE;

-- 3c. every AccountCash row in entry (id) order, with running opening/closing
INSERT INTO account_cash_flow
    (globalOption_id, ledgerKey, transactionMethod_id, accountBank_id, accountMobileBank_id, accountCashId,
     processHead, transactionType, entryType, openingAmount, debit, credit, closingAmount,
     contraType, contraId, contraName, accountRefNo, transactionDate, created, createdBy_id)
SELECT src.store, src.ledgerKey, src.method, src.bank, src.mobile, src.id,
       src.processHead, src.transactionType, 'entry',
       SUM(src.net) OVER w - src.net, src.debit, src.credit, SUM(src.net) OVER w,
       src.contraType, src.contraId, src.contraName, src.accountRefNo, src.transactionDate, NOW(), src.createdBy
FROM (
    SELECT
        ac.id, ac.globalOption_id AS store,
        CONVERT((CASE
            WHEN ac.transactionMethod_id = 1 THEN '1'
            WHEN ac.transactionMethod_id = 2 THEN CONCAT('2:', COALESCE(ac.accountBank_id, 0))
            WHEN ac.transactionMethod_id = 3 THEN (CASE
                WHEN ac.accountMobileBank_id IS NOT NULL THEN CONCAT('3:m', ac.accountMobileBank_id)
                WHEN ac.accountBank_id IS NOT NULL THEN CONCAT('3:b', ac.accountBank_id)
                ELSE '3:0' END)
            WHEN ac.transactionMethod_id IS NULL THEN '0'
            ELSE CAST(ac.transactionMethod_id AS CHAR) END) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ledgerKey,
        ac.transactionMethod_id AS method,
        (CASE WHEN ac.transactionMethod_id = 1 THEN @cash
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
        AND jh.id = IF(COALESCE(ac.debit, 0) > 0, j.accountHeadCredit_id, j.accountHeadDebit_id)
    WHERE ac.globalOption_id = @store
      AND (COALESCE(ac.debit, 0) - COALESCE(ac.credit, 0)) <> 0
) src
JOIN tmp_acf_fresh fr ON fr.ledgerKey = src.ledgerKey
WINDOW w AS (PARTITION BY src.ledgerKey ORDER BY src.id ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW)
ORDER BY src.ledgerKey, src.id;

-- 3d. balance rows: closing and id of each ledger's last row
UPDATE account_cash_flow_balance b
JOIN tmp_acf_fresh fr ON fr.ledgerKey = b.ledgerKey
JOIN (SELECT f.ledgerKey, MAX(f.id) AS lastId
      FROM account_cash_flow f
      WHERE f.globalOption_id = @store
      GROUP BY f.ledgerKey) l ON l.ledgerKey = b.ledgerKey
JOIN account_cash_flow f ON f.id = l.lastId
SET b.closingAmount = f.closingAmount, b.lastFlowId = f.id, b.updated = NOW()
WHERE b.globalOption_id = @store;

DROP TEMPORARY TABLE tmp_acf_fresh;

COMMIT;


-- 4. Check one store: every ledger's closing equals AccountCash (expect 0 rows) --
SELECT b.ledgerKey,
       b.closingAmount                                    AS balance_row,
       f.closingAmount                                    AS last_ledger_row,
       COALESCE(sumf.total, 0)                            AS ledger_sum,
       COALESCE(src.total, 0)                             AS accountcash
FROM account_cash_flow_balance b
LEFT JOIN account_cash_flow f ON f.id = b.lastFlowId
LEFT JOIN (SELECT ledgerKey, ROUND(SUM(debit - credit), 2) AS total
           FROM account_cash_flow WHERE globalOption_id = @store GROUP BY ledgerKey) sumf
       ON sumf.ledgerKey = b.ledgerKey
LEFT JOIN (SELECT CONVERT((CASE
                      WHEN ac.transactionMethod_id = 1 THEN '1'
                      WHEN ac.transactionMethod_id = 2 THEN CONCAT('2:', COALESCE(ac.accountBank_id, 0))
                      WHEN ac.transactionMethod_id = 3 THEN (CASE
                          WHEN ac.accountMobileBank_id IS NOT NULL THEN CONCAT('3:m', ac.accountMobileBank_id)
                          WHEN ac.accountBank_id IS NOT NULL THEN CONCAT('3:b', ac.accountBank_id)
                          ELSE '3:0' END)
                      WHEN ac.transactionMethod_id IS NULL THEN '0'
                      ELSE CAST(ac.transactionMethod_id AS CHAR) END) USING utf8mb4) COLLATE utf8mb4_unicode_ci AS ledgerKey,
                  ROUND(SUM(COALESCE(ac.debit, 0) - COALESCE(ac.credit, 0)), 2) AS total
           FROM AccountCash ac WHERE ac.globalOption_id = @store GROUP BY ledgerKey) src
       ON src.ledgerKey = b.ledgerKey
WHERE b.globalOption_id = @store
  AND NOT (b.closingAmount = COALESCE(f.closingAmount, 0)
           AND b.closingAmount = COALESCE(sumf.total, 0)
           AND b.closingAmount = COALESCE(src.total, 0));


-- 5. All stores (optional) ------------------------------------------------------
-- Runs steps 3a-3d for every store, one transaction per store; stores whose
-- ledgers already have rows are skipped ledger by ledger. Large: ~6.4M
-- AccountCash rows on a full copy. Run from the mysql client, e.g.
--   mysql ... < this-file-section.sql
-- or do it store by store with steps 2-4 instead.
--
-- DELIMITER $$
-- CREATE PROCEDURE acf_backfill_all()
-- BEGIN
--     DECLARE done INT DEFAULT 0;
--     DECLARE s INT;
--     DECLARE cur CURSOR FOR SELECT DISTINCT globalOption_id FROM AccountCash
--                            WHERE globalOption_id IS NOT NULL ORDER BY globalOption_id;
--     DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;
--     OPEN cur;
--     next_store: LOOP
--         FETCH cur INTO s;
--         IF done THEN LEAVE next_store; END IF;
--         SET @store = s;
--         SET @cash = (SELECT id FROM account_bank
--                      WHERE globalOption_id = @store AND method_id = 1 AND isDefault = 1
--                      ORDER BY id LIMIT 1);
--         -- paste steps 3 (START TRANSACTION ... COMMIT) here, unchanged
--     END LOOP;
--     CLOSE cur;
-- END$$
-- DELIMITER ;
-- CALL acf_backfill_all();
-- DROP PROCEDURE acf_backfill_all;
