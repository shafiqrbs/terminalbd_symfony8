-- =============================================================================
-- terminalbd8: live database updates (one common file)
-- -----------------------------------------------------------------------------
-- Every database change the new code needs, in the order to run it. Each step
-- says what it does, whether it changes data, and how to check it.
--
-- Same result as `php bin/console doctrine:migrations:migrate` plus the
-- console backfills; use this file where the console cannot be run
-- (phpMyAdmin, mysql client). Each schema step also records its migration in
-- doctrine_migration_versions, so a later `migrations:migrate` skips it.
--
-- Rules
--   * Back up first:  mysqldump --single-transaction DB > backup-YYYYMMDD.sql
--   * Additive only: new tables and indexes; no existing column or table is
--     renamed or dropped (the old Symfony 2.8 app shares this database).
--   * Safe to re-run: tables use IF NOT EXISTS; an index that already exists
--     fails with error 1061 "Duplicate key name", which just means that step
--     is done - carry on with the next one.
--   * MySQL 8.0+.
--
-- Steps
--   0. Check: which steps are already done                      (read-only)
--   1. medicine_stock_history table          (Version20261201000000 + ...05000000)
--   2. account_cash_flow tables              (Version20261205120000)
--   3. Medicine dashboard indexes            (Version20261205180000)
--   4. Deploy the code, clear the cache
--   5. Cash flow ledger backfill, per store                     (writes data)
--   6. Medicine stock ledger opening rows                       (writes data)
--   7. Query speed indexes, round 2           (Version20261206090000)
--   8. Hospital list / filter indexes         (Version20261207090000)
--   9. Business invoices approved twice: remove the extra accounting rows
--      (console command, writes data; after step 5)
--  10. Hospital payment / doctor-invoice date indexes (Version20261208090000)
--
-- New database changes go at the end of this file as the next numbered step.
-- =============================================================================


-- =============================================================================
-- 0. Check: which steps are already done (read-only)
-- -----------------------------------------------------------------------------
-- Lists the tables and indexes the steps below create. A row with done = 1 is
-- already there; skip that step.
-- =============================================================================
SELECT 'step 1: medicine_stock_history' AS step,
       COUNT(*) > 0 AS done
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'medicine_stock_history'
UNION ALL
SELECT 'step 2: account_cash_flow + _balance', COUNT(*) = 2
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('account_cash_flow', 'account_cash_flow_balance')
UNION ALL
SELECT CONCAT('step 3: ', t.tbl, '.', t.idx),
       EXISTS (SELECT 1 FROM information_schema.STATISTICS s
               WHERE s.TABLE_SCHEMA = DATABASE() AND s.TABLE_NAME = t.tbl AND s.INDEX_NAME = t.idx)
FROM (SELECT 'medicine_sales' tbl, 'IDX_MS_CONFIG_PROCESS_CREATED' idx
      UNION ALL SELECT 'account_purchase', 'IDX_AP_OPTION_PROCESS_CREATED'
      UNION ALL SELECT 'Expenditure', 'IDX_EXP_OPTION_PROCESS_UPDATED'
      UNION ALL SELECT 'medicine_stock', 'IDX_MST_CONFIG_MIN') t
UNION ALL
SELECT CONCAT('step 7: ', t.tbl, '.', t.idx),
       EXISTS (SELECT 1 FROM information_schema.STATISTICS s
               WHERE s.TABLE_SCHEMA = DATABASE() AND s.TABLE_NAME = t.tbl AND s.INDEX_NAME = t.idx)
FROM (SELECT 'AccountCash' tbl, 'IDX_AC_OPTION_METHOD_UPDATED' idx
      UNION ALL SELECT 'AccountCash', 'IDX_AC_OPTION_HEAD_UPDATED'
      UNION ALL SELECT 'AccountCash', 'IDX_AC_OPTION_UPDATED'
      UNION ALL SELECT 'account_sales', 'IDX_AS_OPTION_PROCESS_UPDATED'
      UNION ALL SELECT 'account_sales', 'IDX_AS_OPTION_CUSTOMER'
      UNION ALL SELECT 'account_sales', 'IDX_AS_OPTION_UPDATED_CODE'
      UNION ALL SELECT 'account_sales', 'IDX_AS_OPTION_HEAD'
      UNION ALL SELECT 'account_sales', 'IDX_AS_OPTION_CREATEDBY'
      UNION ALL SELECT 'medicine_sales', 'IDX_MS_CONFIG_CREATED'
      UNION ALL SELECT 'medicine_sales', 'IDX_MS_CONFIG_UPDATED_CODE'
      UNION ALL SELECT 'medicine_sales', 'IDX_MS_CONFIG_DEVICE'
      UNION ALL SELECT 'medicine_sales_item', 'IDX_MSI_STOCK_QTY'
      UNION ALL SELECT 'medicine_purchase', 'IDX_MP_CONFIG_PROCESS_CREATED'
      UNION ALL SELECT 'medicine_purchase', 'IDX_MP_CONFIG_CREATED'
      UNION ALL SELECT 'medicine_purchase', 'IDX_MP_CONFIG_UPDATED_CODE'
      UNION ALL SELECT 'medicine_purchase', 'IDX_MP_CONFIG_DEVICE'
      UNION ALL SELECT 'account_purchase', 'IDX_AP_OPTION_PROCESS_UPDATED'
      UNION ALL SELECT 'account_purchase', 'IDX_AP_OPTION_COMPANY'
      UNION ALL SELECT 'account_purchase', 'IDX_AP_OPTION_UPDATED_CODE'
      UNION ALL SELECT 'hms_invoice', 'IDX_HI_CONFIG_MODE_PROCESS_CREATED'
      UNION ALL SELECT 'hms_invoice', 'IDX_HI_CONFIG_UPDATED_CODE'
      UNION ALL SELECT 'hms_invoice', 'IDX_HI_CONFIG_CREATEDBY'
      UNION ALL SELECT 'Customer', 'IDX_CUST_OPTION_MOBILE'
      UNION ALL SELECT 'Customer', 'IDX_CUST_OPTION_CUSTOMERID') t
UNION ALL
SELECT CONCAT('step 8: ', t.tbl, '.', t.idx),
       EXISTS (SELECT 1 FROM information_schema.STATISTICS s
               WHERE s.TABLE_SCHEMA = DATABASE() AND s.TABLE_NAME = t.tbl AND s.INDEX_NAME = t.idx)
FROM (SELECT 'hms_invoice_particular' tbl, 'IDX_HIP_INVOICE_PARTICULAR' idx
      UNION ALL SELECT 'hms_invoice', 'IDX_HI_CONFIG_ASSIGN_MODE'
      UNION ALL SELECT 'hms_invoice', 'IDX_HI_CONFIG_REFERRED_MODE') t
UNION ALL
SELECT CONCAT('step 10: ', t.tbl, '.', t.idx),
       EXISTS (SELECT 1 FROM information_schema.STATISTICS s
               WHERE s.TABLE_SCHEMA = DATABASE() AND s.TABLE_NAME = t.tbl AND s.INDEX_NAME = t.idx)
FROM (SELECT 'hms_invoice_transaction' tbl, 'IDX_HIT_UPDATED' idx
      UNION ALL SELECT 'hms_invoice_transaction', 'IDX_HIT_CREATED'
      UNION ALL SELECT 'hms_doctor_invoice', 'IDX_HDI_CONFIG_PROCESS_UPDATED') t;

-- migrations already recorded
SELECT version, executed_at FROM doctrine_migration_versions
WHERE version LIKE 'DoctrineMigrations\\\\Version202612%' ORDER BY version;


-- =============================================================================
-- 1. medicine_stock_history table (Medicine stock ledger)
-- -----------------------------------------------------------------------------
-- One row per stock movement of a medicine (purchase, sale, return, damage,
-- adjustment, transfer) with opening and closing quantity. The app writes it
-- on every stock change; the Stock Ledger report reads it.
-- Keys: medicine (item_id) and store (medicineConfig_id) CASCADE; source lines,
-- warehouse and user SET NULL, so deleting a sale or purchase line never cuts
-- rows out of the middle of the ledger (Version20261205000000).
-- Changes data: no (new empty table).  Time: instant.
-- =============================================================================
CREATE TABLE IF NOT EXISTS medicine_stock_history (
    id INT AUTO_INCREMENT NOT NULL,
    process VARCHAR(255) DEFAULT NULL,
    opening DOUBLE PRECISION DEFAULT NULL,
    quantity DOUBLE PRECISION DEFAULT NULL,
    openingQuantity DOUBLE PRECISION DEFAULT NULL,
    closingQuantity DOUBLE PRECISION DEFAULT NULL,
    purchaseQuantity DOUBLE PRECISION DEFAULT NULL,
    purchaseReturnQuantity DOUBLE PRECISION DEFAULT NULL,
    salesQuantity DOUBLE PRECISION DEFAULT NULL,
    transferQuantity DOUBLE PRECISION DEFAULT NULL,
    salesReturnQuantity DOUBLE PRECISION DEFAULT NULL,
    damageQuantity DOUBLE PRECISION DEFAULT NULL,
    bonusQuantity DOUBLE PRECISION DEFAULT NULL,
    bonusSalesQuantity DOUBLE PRECISION DEFAULT NULL,
    spoilQuantity DOUBLE PRECISION DEFAULT NULL,
    adjustmentQuantity DOUBLE PRECISION DEFAULT NULL,
    salesPrice DOUBLE PRECISION DEFAULT NULL,
    purchasePrice DOUBLE PRECISION DEFAULT NULL,
    created DATETIME NOT NULL,
    medicineConfig_id INT DEFAULT NULL,
    item_id INT DEFAULT NULL,
    purchaseItem_id INT DEFAULT NULL,
    purchaseReturnItem_id INT DEFAULT NULL,
    salesItem_id BIGINT DEFAULT NULL,
    salesReturnItem_id INT DEFAULT NULL,
    damageItem_id INT DEFAULT NULL,
    wearHouse_id INT DEFAULT NULL,
    itemTransfer_id INT DEFAULT NULL,
    adjustmentItem_id INT DEFAULT NULL,
    createdBy_id INT DEFAULT NULL,
    INDEX IDX_158D3D2972E80754 (medicineConfig_id),
    INDEX IDX_158D3D29126F525E (item_id),
    INDEX IDX_158D3D29FF8E8E14 (purchaseItem_id),
    INDEX IDX_158D3D294D03C862 (purchaseReturnItem_id),
    INDEX IDX_158D3D29615DE49 (salesItem_id),
    INDEX IDX_158D3D291554327A (salesReturnItem_id),
    INDEX IDX_158D3D29371B9452 (damageItem_id),
    INDEX IDX_158D3D291D17E859 (wearHouse_id),
    INDEX IDX_158D3D29B161F0A (itemTransfer_id),
    INDEX IDX_158D3D29EBD88607 (adjustmentItem_id),
    INDEX IDX_158D3D293174800F (createdBy_id),
    PRIMARY KEY (id),
    CONSTRAINT FK_158D3D2972E80754 FOREIGN KEY (medicineConfig_id) REFERENCES medicine_config (id) ON DELETE CASCADE,
    CONSTRAINT FK_158D3D29126F525E FOREIGN KEY (item_id) REFERENCES medicine_stock (id) ON DELETE CASCADE,
    CONSTRAINT FK_158D3D29FF8E8E14 FOREIGN KEY (purchaseItem_id) REFERENCES medicine_purchase_item (id) ON DELETE SET NULL,
    CONSTRAINT FK_158D3D294D03C862 FOREIGN KEY (purchaseReturnItem_id) REFERENCES medicine_purchase_return_item (id) ON DELETE SET NULL,
    CONSTRAINT FK_158D3D29615DE49 FOREIGN KEY (salesItem_id) REFERENCES medicine_sales_item (id) ON DELETE SET NULL,
    CONSTRAINT FK_158D3D291554327A FOREIGN KEY (salesReturnItem_id) REFERENCES medicine_sales_return (id) ON DELETE SET NULL,
    CONSTRAINT FK_158D3D29371B9452 FOREIGN KEY (damageItem_id) REFERENCES medicine_damage (id) ON DELETE SET NULL,
    CONSTRAINT FK_158D3D291D17E859 FOREIGN KEY (wearHouse_id) REFERENCES medicine_particular (id) ON DELETE SET NULL,
    CONSTRAINT FK_158D3D29B161F0A FOREIGN KEY (itemTransfer_id) REFERENCES medicine_transfer_item (id) ON DELETE SET NULL,
    CONSTRAINT FK_158D3D29EBD88607 FOREIGN KEY (adjustmentItem_id) REFERENCES medicine_stock_adjustment (id) ON DELETE SET NULL,
    CONSTRAINT FK_158D3D293174800F FOREIGN KEY (createdBy_id) REFERENCES fos_user (id) ON DELETE SET NULL
) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`;

-- 1b. Only if the table already existed from an older run with CASCADE keys:
--     switch the nine source / warehouse / user keys to SET NULL.
--     Check first (expect 0 rows once done):
SELECT CONSTRAINT_NAME, DELETE_RULE FROM information_schema.REFERENTIAL_CONSTRAINTS
WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = 'medicine_stock_history'
  AND DELETE_RULE = 'CASCADE'
  AND CONSTRAINT_NAME NOT IN ('FK_158D3D2972E80754', 'FK_158D3D29126F525E');
--     If it lists keys, run (one statement for all nine):
-- ALTER TABLE medicine_stock_history
--     DROP FOREIGN KEY FK_158D3D29FF8E8E14, ADD CONSTRAINT FK_158D3D29FF8E8E14 FOREIGN KEY (purchaseItem_id) REFERENCES medicine_purchase_item (id) ON DELETE SET NULL,
--     DROP FOREIGN KEY FK_158D3D294D03C862, ADD CONSTRAINT FK_158D3D294D03C862 FOREIGN KEY (purchaseReturnItem_id) REFERENCES medicine_purchase_return_item (id) ON DELETE SET NULL,
--     DROP FOREIGN KEY FK_158D3D29615DE49,  ADD CONSTRAINT FK_158D3D29615DE49  FOREIGN KEY (salesItem_id) REFERENCES medicine_sales_item (id) ON DELETE SET NULL,
--     DROP FOREIGN KEY FK_158D3D291554327A, ADD CONSTRAINT FK_158D3D291554327A FOREIGN KEY (salesReturnItem_id) REFERENCES medicine_sales_return (id) ON DELETE SET NULL,
--     DROP FOREIGN KEY FK_158D3D29371B9452, ADD CONSTRAINT FK_158D3D29371B9452 FOREIGN KEY (damageItem_id) REFERENCES medicine_damage (id) ON DELETE SET NULL,
--     DROP FOREIGN KEY FK_158D3D291D17E859, ADD CONSTRAINT FK_158D3D291D17E859 FOREIGN KEY (wearHouse_id) REFERENCES medicine_particular (id) ON DELETE SET NULL,
--     DROP FOREIGN KEY FK_158D3D29B161F0A,  ADD CONSTRAINT FK_158D3D29B161F0A  FOREIGN KEY (itemTransfer_id) REFERENCES medicine_transfer_item (id) ON DELETE SET NULL,
--     DROP FOREIGN KEY FK_158D3D29EBD88607, ADD CONSTRAINT FK_158D3D29EBD88607 FOREIGN KEY (adjustmentItem_id) REFERENCES medicine_stock_adjustment (id) ON DELETE SET NULL,
--     DROP FOREIGN KEY FK_158D3D293174800F, ADD CONSTRAINT FK_158D3D293174800F FOREIGN KEY (createdBy_id) REFERENCES fos_user (id) ON DELETE SET NULL;

-- 1c. Record both migrations as run
INSERT IGNORE INTO doctrine_migration_versions (version, executed_at, execution_time) VALUES
    ('DoctrineMigrations\\Version20261201000000', NOW(), 0),
    ('DoctrineMigrations\\Version20261205000000', NOW(), 0);


-- =============================================================================
-- 2. account_cash_flow tables (Cash Flow Ledger)
-- -----------------------------------------------------------------------------
-- account_cash_flow: one row per money movement of an account (Cash, each
-- bank, each mobile account) with opening, debit (receive), credit (payment)
-- and closing. account_cash_flow_balance: each ledger's current closing, also
-- used as its lock. Cash Overview, Cash Summary, MIS Reports, the Cash Flow
-- Ledger page and the Medicine dashboard's Balance / Expense cards read them.
-- Once the tables exist the app keeps them up to date on every cash entry.
-- Changes data: no (new empty tables).  Time: instant.
-- =============================================================================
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

-- 2b. Record the migration as run, so doctrine:migrations:migrate skips it later
INSERT IGNORE INTO doctrine_migration_versions (version, executed_at, execution_time)
VALUES ('DoctrineMigrations\\Version20261205120000', NOW(), 0);


-- =============================================================================
-- 3. Medicine dashboard indexes (speed)
-- -----------------------------------------------------------------------------
-- The dashboard's "today / this month" queries had only a store index and
-- read every row of the store (675k sales for one store: 13-23 s per page).
-- These date indexes bring it to about 0.5 s.
-- Built online (INPLACE, LOCK=NONE): the tables stay readable and writable.
-- Changes data: no.  Time: seconds to a few minutes (medicine_sales is large).
-- Error 1061 "Duplicate key name" = already there; go to the next one.
-- =============================================================================

-- 3a. Sales: today's sales cards, sales by user, daily / hourly / monthly charts
ALTER TABLE medicine_sales
    ADD INDEX IDX_MS_CONFIG_PROCESS_CREATED (medicineConfig_id, process, created),
    ALGORITHM=INPLACE, LOCK=NONE;

-- 3b. Purchase card (account_purchase by store, process and date)
ALTER TABLE account_purchase
    ADD INDEX IDX_AP_OPTION_PROCESS_CREATED (globalOption_id, process, created),
    ALGORITHM=INPLACE, LOCK=NONE;

-- 3c. Expense heads (Expenditure by store, process and date)
ALTER TABLE Expenditure
    ADD INDEX IDX_EXP_OPTION_PROCESS_UPDATED (globalOption_id, process, updated),
    ALGORITHM=INPLACE, LOCK=NONE;

-- 3d. Current Short List count (stock at or below its minimum)
ALTER TABLE medicine_stock
    ADD INDEX IDX_MST_CONFIG_MIN (medicineConfig_id, minQuantity),
    ALGORITHM=INPLACE, LOCK=NONE;

-- 3e. Record the migration as run
INSERT IGNORE INTO doctrine_migration_versions (version, executed_at, execution_time)
VALUES ('DoctrineMigrations\\Version20261205180000', NOW(), 0);


-- =============================================================================
-- 4. Deploy the code (not SQL)
-- -----------------------------------------------------------------------------
--   git pull origin master
--   composer install --no-dev --optimize-autoloader
--   php bin/console cache:clear --env=prod
-- Then step 5 for each store. New cash entries already reach the ledger;
-- step 5 adds the history from before the deploy.
-- =============================================================================


-- =============================================================================
-- 5. Cash flow ledger backfill, per store (writes data)
-- -----------------------------------------------------------------------------
-- Copies each store's AccountCash history into account_cash_flow in entry
-- order, with running opening / closing balances. Until a store is backfilled
-- its cash pages keep using the old AccountCash queries.
-- Console equivalent: php bin/console app:accounting:cash-flow --store=ID --execute
-- Set @store, run 5.1 (preview), 5.2 (write), 5.3 (check: expect 0 rows).
-- Safe to re-run: ledgers that already have rows are never rewritten.
-- Run at a quiet time: 5.2 locks the store's ledger while it writes.
-- =============================================================================
-- 5.0 Store to work on (steps 5.1-5.3) ---------------------------------------------------
SET @store = 154;
-- the store's default Cash account: Cash rows are filed under it (NULL = Unassigned)
SET @cash = (SELECT id FROM account_bank
             WHERE globalOption_id = @store AND method_id = 1 AND isDefault = 1
             ORDER BY id LIMIT 1);


-- 5.1 Preview (read-only): ledgers and rows that step 5.2 would write ---------------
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


-- 5.2 Backfill one store -------------------------------------------------------------
START TRANSACTION;

-- 5.2a a balance row per ledger (also the ledger's lock)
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

-- 5.2b lock the ledgers that have no rows yet; only these are written
DROP TEMPORARY TABLE IF EXISTS tmp_acf_fresh;
CREATE TEMPORARY TABLE tmp_acf_fresh (ledgerKey VARCHAR(30) COLLATE utf8mb4_unicode_ci PRIMARY KEY);
INSERT INTO tmp_acf_fresh (ledgerKey)
SELECT b.ledgerKey FROM account_cash_flow_balance b
WHERE b.globalOption_id = @store AND b.lastFlowId IS NULL
  AND NOT EXISTS (SELECT 1 FROM account_cash_flow f WHERE f.globalOption_id = @store AND f.ledgerKey = b.ledgerKey)
ORDER BY b.ledgerKey
FOR UPDATE;

-- 5.2c every AccountCash row in entry (id) order, with running opening/closing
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

-- 5.2d balance rows: closing and id of each ledger's last row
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


-- 5.3 Check one store: every ledger's closing equals AccountCash (expect 0 rows) --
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


-- 5.4 All stores (optional) ------------------------------------------------------
-- Runs steps 5.2a-5.2d for every store, one transaction per store; stores whose
-- ledgers already have rows are skipped ledger by ledger. Large: ~6.4M
-- AccountCash rows on a full copy. Run from the mysql client, e.g.
--   mysql ... < this-file-section.sql
-- or do it store by store with steps 5.1-5.3 instead.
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
--         -- paste step 5.2 (START TRANSACTION ... COMMIT) here, unchanged
--     END LOOP;
--     CLOSE cur;
-- END$$
-- DELIMITER ;
-- CALL acf_backfill_all();
-- DROP PROCEDURE acf_backfill_all;


-- =============================================================================
-- 6. Medicine stock ledger opening rows (writes data, optional)
-- -----------------------------------------------------------------------------
-- Adds one 'opening' row per medicine with stock (quantity = current
-- remainingQuantity), so the Stock Ledger continues from today's stock.
-- Medicines that already have ledger rows, and zero-stock medicines, are
-- skipped. Alternative: php bin/console app:medicine:stock-history:backfill,
-- which rebuilds past history instead (slower, complete).
-- Run at a quiet time: 6.2 locks the stock rows it reads until COMMIT.
-- =============================================================================
-- 6.1 Preview (read-only): how many rows would be inserted ----------------------
SELECT COUNT(*)                        AS would_insert,
       SUM(s.remainingQuantity < 0)    AS negative_stock
FROM medicine_stock s
WHERE COALESCE(s.remainingQuantity, 0) <> 0
  AND NOT EXISTS (SELECT 1 FROM medicine_stock_history h WHERE h.item_id = s.id)
  -- AND s.medicineConfig_id = 91
;


-- 6.2 Insert --------------------------------------------------------------------
START TRANSACTION;

INSERT INTO medicine_stock_history
    (medicineConfig_id, item_id, process,
     opening, openingQuantity, quantity, closingQuantity,
     purchaseQuantity, purchaseReturnQuantity, salesQuantity, salesReturnQuantity,
     damageQuantity, adjustmentQuantity, transferQuantity,
     bonusQuantity, bonusSalesQuantity, spoilQuantity,
     purchasePrice, salesPrice, created)
SELECT
     s.medicineConfig_id, s.id, 'opening',
     0, 0, s.remainingQuantity, s.remainingQuantity,
     0, 0, 0, 0,
     0, 0, 0,
     0, 0, 0,
     s.purchasePrice, s.salesPrice,
     NOW()                    -- local time; use UTC_TIMESTAMP() to match rows the app writes (UTC)
FROM medicine_stock s
WHERE COALESCE(s.remainingQuantity, 0) <> 0          -- skip medicines with no stock
  AND NOT EXISTS (                                  -- skip medicines that already have ledger rows
        SELECT 1 FROM medicine_stock_history h WHERE h.item_id = s.id)
  -- AND s.medicineConfig_id = 91
ORDER BY s.id
FOR UPDATE;

COMMIT;


-- 6.3 Check: each medicine's last ledger closing equals its stock (expect 0) ---
SELECT COUNT(*) AS mismatches
FROM medicine_stock s
JOIN medicine_stock_history h
  ON h.id = (SELECT MAX(id) FROM medicine_stock_history WHERE item_id = s.id)
WHERE ROUND(h.closingQuantity, 4) <> ROUND(s.remainingQuantity, 4)
  -- AND s.medicineConfig_id = 91
;


-- 6.4 Undo (only if needed, before any live rows are added on top) -------------
-- DELETE FROM medicine_stock_history
-- WHERE process = 'opening' AND purchaseItem_id IS NULL AND salesItem_id IS NULL
--   AND created >= '2026-12-05 00:00:00'          -- the day the insert was run
--   -- AND medicineConfig_id = 91
-- ;


-- =============================================================================
-- 7. Query speed indexes, round 2 (cash, sales, purchase, hospital, customer)
-- -----------------------------------------------------------------------------
-- The big tables had only one-column indexes, so cash pages, sales lists,
-- reports and the per-sale balance / invoice-number queries read every row of
-- the store. Measured on a copy of live data (largest store), page times:
--   hand cash 8.7 s -> 0.42 s, cash monthly 92 s -> 0.44 s,
--   account sales 8.8 s -> 0.50 s; per POS sale: MAX(code) 1 s -> 2 ms.
-- Full figures: docs/plans/query-performance.md (migration Version20261206090000).
-- Built online (INPLACE, LOCK=NONE): tables stay readable and writable.
-- Changes data: no.  Time: 2.7 min in all on the local copy (43M rows);
-- allow 10-20 min on the server. medicine_sales_item (16.5M rows) is slowest.
-- Disk: +2.5 GB of index (account_sales 0.9, AccountCash 0.6, medicine_sales_item
-- 0.5, medicine_sales 0.35). Check free disk first; run at a quiet hour.
-- Error 1061 "Duplicate key name" = already there; go to the next one.
-- Check: step 0 lists each index with done = 1.
-- =============================================================================

-- 7a. AccountCash
ALTER TABLE AccountCash ADD INDEX IDX_AC_OPTION_METHOD_UPDATED (globalOption_id, transactionMethod_id, updated, debit, credit), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE AccountCash ADD INDEX IDX_AC_OPTION_HEAD_UPDATED (globalOption_id, processHead, updated, debit, credit), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE AccountCash ADD INDEX IDX_AC_OPTION_UPDATED (globalOption_id, updated, debit, credit), ALGORITHM=INPLACE, LOCK=NONE;

-- 7b. account_sales
ALTER TABLE account_sales ADD INDEX IDX_AS_OPTION_PROCESS_UPDATED (globalOption_id, process, updated), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE account_sales ADD INDEX IDX_AS_OPTION_CUSTOMER (globalOption_id, customer_id, process, totalAmount, amount), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE account_sales ADD INDEX IDX_AS_OPTION_UPDATED_CODE (globalOption_id, updated, code), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE account_sales ADD INDEX IDX_AS_OPTION_HEAD (globalOption_id, processHead), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE account_sales ADD INDEX IDX_AS_OPTION_CREATEDBY (globalOption_id, createdBy_id), ALGORITHM=INPLACE, LOCK=NONE;

-- 7c. medicine_sales
ALTER TABLE medicine_sales ADD INDEX IDX_MS_CONFIG_CREATED (medicineConfig_id, created), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE medicine_sales ADD INDEX IDX_MS_CONFIG_UPDATED_CODE (medicineConfig_id, updated, code), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE medicine_sales ADD INDEX IDX_MS_CONFIG_DEVICE (medicineConfig_id, deviceSalesId), ALGORITHM=INPLACE, LOCK=NONE;

-- 7d. medicine_sales_item
ALTER TABLE medicine_sales_item ADD INDEX IDX_MSI_STOCK_QTY (medicineStock_id, quantity), ALGORITHM=INPLACE, LOCK=NONE;

-- 7e. medicine_purchase
ALTER TABLE medicine_purchase ADD INDEX IDX_MP_CONFIG_PROCESS_CREATED (medicineConfig_id, process, created), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE medicine_purchase ADD INDEX IDX_MP_CONFIG_CREATED (medicineConfig_id, created), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE medicine_purchase ADD INDEX IDX_MP_CONFIG_UPDATED_CODE (medicineConfig_id, updated, code), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE medicine_purchase ADD INDEX IDX_MP_CONFIG_DEVICE (medicineConfig_id, devicePurchaseId), ALGORITHM=INPLACE, LOCK=NONE;

-- 7f. account_purchase
ALTER TABLE account_purchase ADD INDEX IDX_AP_OPTION_PROCESS_UPDATED (globalOption_id, process, updated), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE account_purchase ADD INDEX IDX_AP_OPTION_COMPANY (globalOption_id, companyName), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE account_purchase ADD INDEX IDX_AP_OPTION_UPDATED_CODE (globalOption_id, updated, code), ALGORITHM=INPLACE, LOCK=NONE;

-- 7g. hms_invoice
ALTER TABLE hms_invoice ADD INDEX IDX_HI_CONFIG_MODE_PROCESS_CREATED (hospitalConfig_id, invoiceMode, process, created), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE hms_invoice ADD INDEX IDX_HI_CONFIG_UPDATED_CODE (hospitalConfig_id, updated, code), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE hms_invoice ADD INDEX IDX_HI_CONFIG_CREATEDBY (hospitalConfig_id, createdBy_id), ALGORITHM=INPLACE, LOCK=NONE;

-- 7h. Customer
ALTER TABLE Customer ADD INDEX IDX_CUST_OPTION_MOBILE (globalOption_id, mobile), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE Customer ADD INDEX IDX_CUST_OPTION_CUSTOMERID (globalOption_id, customerId), ALGORITHM=INPLACE, LOCK=NONE;

-- 7i. Record the migration as run
INSERT IGNORE INTO doctrine_migration_versions (version, executed_at, execution_time)
VALUES ('DoctrineMigrations\\Version20261206090000', NOW(), 0);


-- =============================================================================
-- 8. Hospital list / filter indexes (query speed, round 2 follow-up)
-- -----------------------------------------------------------------------------
-- The lab report list counted the hospital's invoice lines through the
-- one-column invoice index, and the doctor filter dropdowns on the invoice
-- list grouped every invoice of the hospital from the table rows.
-- Measured on a copy of live data (largest hospital): report list count
-- 0.81 s -> 0.61 s, page query 0.89 s -> 0.14 s (with the code change);
-- doctor dropdowns 0.43 s -> 0.17 s and 0.37 s -> 0.15 s.
-- Full figures: docs/plans/query-performance.md (migration Version20261207090000).
-- Built online (INPLACE, LOCK=NONE). Changes data: no.
-- Time: under 2 s locally (0.6M + 0.3M rows). Disk: +36 MB.
-- Error 1061 "Duplicate key name" = already there; go to the next one.
-- Check: step 0 lists each index with done = 1.
-- =============================================================================

ALTER TABLE hms_invoice_particular ADD INDEX IDX_HIP_INVOICE_PARTICULAR (hmsInvoice_id, particular_id), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE hms_invoice ADD INDEX IDX_HI_CONFIG_ASSIGN_MODE (hospitalConfig_id, assignDoctor_id, invoiceMode), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE hms_invoice ADD INDEX IDX_HI_CONFIG_REFERRED_MODE (hospitalConfig_id, referredDoctor_id, invoiceMode), ALGORITHM=INPLACE, LOCK=NONE;

-- Record the migration as run
INSERT IGNORE INTO doctrine_migration_versions (version, executed_at, execution_time)
VALUES ('DoctrineMigrations\\Version20261207090000', NOW(), 0);


-- =============================================================================
-- 9. Business invoices approved twice: remove the extra accounting rows
--    (console command, not SQL; writes data)
-- -----------------------------------------------------------------------------
-- Approving a Business invoice writes one "Sales" row to account_sales; the
-- Reverse action deletes it. Invoices approved again without a reverse -
-- mostly through the edit URL, which reopened finished invoices until commit
-- 3102cb6b2, or a double submit - carry 2-4 rows, so the sale counts 2-4
-- times in the customer's balance and, where money was received, in cash.
-- Local copy: 137 invoices, 141 extra rows.
--
-- The command keeps, per invoice, the row that matches the invoice's current
-- total and removes the others: their cash rows through the cash flow ledger
-- (reversal rows are written), the customer's later stored running balances
-- lowered by the removed amount, then the row itself. Customers whose balance
-- would end below zero are left alone: their duplicate was most likely
-- settled by hand (payment or credit) and needs a person to check it.
--
-- Run it inside the app container (Coolify: the app's Terminal tab), after the
-- code is deployed and after step 5 (cash flow ledger) for these stores.
-- Back up first. The dry run does the work in a transaction and rolls it back.
--
--   php bin/console app:business:invoice-accounting-dedupe --all --report=/tmp/dedupe-plan.csv
--   php bin/console app:business:invoice-accounting-dedupe --all --execute
--
-- One store only: --store=<globalOption id> instead of --all.
-- Check (read-only): no invoice left with more than one Sales row except the
-- ones the dry run listed as "left alone":
-- =============================================================================

SELECT a.businessInvoice_id, COUNT(*) sales_rows
FROM account_sales a
WHERE a.processType = 'Sales' AND a.businessInvoice_id IS NOT NULL
GROUP BY a.businessInvoice_id
HAVING COUNT(*) > 1;


-- =============================================================================
-- 10. Hospital payment / doctor-invoice date indexes (Hospital speed pass)
-- -----------------------------------------------------------------------------
-- The sales summary, the hospital dashboard and the sales details report
-- total payments (hms_invoice_transaction) and doctor payments
-- (hms_doctor_invoice) for a date range. Neither table had a date index, so
-- each total read every payment of the hospital through its invoices.
-- Measured on a copy of live data (largest hospital, 1-21 Nov):
-- sales summary 1.8 s -> 0.66 s, dashboard 0.86 s -> 0.14 s,
-- sales details 0.20 s -> 0.03 s.
-- Full figures: docs/plans/query-performance.md (migration Version20261208090000).
-- Built online (INPLACE, LOCK=NONE). Changes data: no.
-- Time: about 1 s per index locally (0.3M and 0.18M rows). Disk: +17 MB.
-- Error 1061 "Duplicate key name" = already there; go to the next one.
-- Check: step 0 lists each index with done = 1.
-- =============================================================================

ALTER TABLE hms_invoice_transaction ADD INDEX IDX_HIT_UPDATED (updated), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE hms_invoice_transaction ADD INDEX IDX_HIT_CREATED (created), ALGORITHM=INPLACE, LOCK=NONE;
ALTER TABLE hms_doctor_invoice ADD INDEX IDX_HDI_CONFIG_PROCESS_UPDATED (hospitalConfig_id, process, updated), ALGORITHM=INPLACE, LOCK=NONE;

-- Record the migration as run
INSERT IGNORE INTO doctrine_migration_versions (version, executed_at, execution_time)
VALUES ('DoctrineMigrations\\Version20261208090000', NOW(), 0);
