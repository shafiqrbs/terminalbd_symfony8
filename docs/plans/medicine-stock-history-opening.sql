-- NOTE: for server deployment use docs/sql/live-database-updates.sql, which
-- holds every live database change in order (this script is its step 6).
-- =============================================================================
-- Medicine stock ledger: opening rows from the current stock
-- -----------------------------------------------------------------------------
-- Adds one 'opening' row per medicine to medicine_stock_history:
--   opening = 0, quantity = closing = medicine_stock.remainingQuantity
-- so every later ledger row continues from today's stock.
--
-- Skips medicines that already have ledger rows, and medicines with zero stock.
-- Alternative to the backfill command (app:medicine:stock-history:backfill):
-- that command skips medicines with ledger rows, so after this insert those
-- medicines' history starts today, without past purchases and sales.
--
-- Plan: docs/plans/medicine-stock-history.md
-- Run at a quiet time: it locks the stock rows it reads until COMMIT.
-- To limit to one tenant, uncomment the medicineConfig_id line in steps 1-3.
-- =============================================================================


-- 1. Preview (read-only): how many rows would be inserted ----------------------
SELECT COUNT(*)                        AS would_insert,
       SUM(s.remainingQuantity < 0)    AS negative_stock
FROM medicine_stock s
WHERE COALESCE(s.remainingQuantity, 0) <> 0
  AND NOT EXISTS (SELECT 1 FROM medicine_stock_history h WHERE h.item_id = s.id)
  -- AND s.medicineConfig_id = 91
;


-- 2. Insert --------------------------------------------------------------------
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


-- 3. Check: each medicine's last ledger closing equals its stock (expect 0) ---
SELECT COUNT(*) AS mismatches
FROM medicine_stock s
JOIN medicine_stock_history h
  ON h.id = (SELECT MAX(id) FROM medicine_stock_history WHERE item_id = s.id)
WHERE ROUND(h.closingQuantity, 4) <> ROUND(s.remainingQuantity, 4)
  -- AND s.medicineConfig_id = 91
;


-- 4. Undo (only if needed, before any live rows are added on top) -------------
-- DELETE FROM medicine_stock_history
-- WHERE process = 'opening' AND purchaseItem_id IS NULL AND salesItem_id IS NULL
--   AND created >= '2026-12-05 00:00:00'          -- the day the insert was run
--   -- AND medicineConfig_id = 91
-- ;
