# Medicine Stock History – Entity & Business Logic (requirements)

Received from the product owner on 2026-12-05. This is the source of truth; the plan in
`medicine-stock-history.md` implements it.

## 1. Entity: MedicineStockHistory

Whenever a stock-related transaction is completed and approved, the corresponding data must be
inserted into the `medicine_stock_history` table.

The following transactions must generate records in `medicine_stock_history`:

- Purchase
- Sales
- Purchase Return
- Sales Return
- Damage
- Adjustment
- MedicineTransferItem
- AdjustmentItem

## 2. Stock Quantity Management (Business Logic)

Stock quantity must be increased or decreased according to the transaction type.

**Stock Increase (+):**
- Purchase
- Sales Return
- AdjustmentItem (when Quantity is Positive)

**Stock Decrease (−):**
- Sales
- Purchase Return
- Damage
- Adjustment (when Quantity is Negative)

**Medicine Transfer:**
- Deduct stock from the source warehouse.
- Add stock to the destination warehouse.

## 3. Opening Quantity & Closing Quantity Management

Whenever a new Stock History record is created, the following rules must be followed:

- The `openingQuantity` of a new row must be the `closingQuantity` of the previous Stock History
  record for the same product and warehouse.
- If no previous history record exists, use the current stock from the `medicine_stock` table as
  the opening quantity.
- Calculate `closingQuantity` by adding or subtracting the transaction quantity from the opening
  quantity.
- The new row's `closingQuantity` must always match the `remainingQuantity` in the
  `medicine_stock` table.

**Calculation formula:**
- Stock Increase: Closing Quantity = Opening Quantity + Quantity
- Stock Decrease: Closing Quantity = Opening Quantity − Quantity

## 4. Approval-Based Stock History Entry

- No record should be inserted into `medicine_stock_history` before the corresponding transaction
  is approved.
- Once a transaction is approved, the corresponding Stock History record must be generated.
- Stock updates and Stock History entries must be processed within the same database transaction.
- If a transaction is rejected or cancelled before approval, no Stock History record should be
  generated.

## 5. Important Validation & Business Rules

- Each Stock History entry must be associated with the correct Product and Warehouse.
- Ensure that the same transaction cannot generate duplicate Stock History entries.
- Opening and Closing Quantities must be maintained sequentially and accurately.
- Stock quantities in `medicine_stock` and `medicine_stock_history` must always remain consistent.
- Use database transactions and appropriate locking mechanisms to prevent incorrect stock
  calculations during concurrent transactions.

## 6. Expected Outcome

The `medicine_stock_history` table will act as a complete Stock Ledger, maintaining a
chronological record of every stock movement. It must provide accurate information about:

- Opening Stock
- Stock In
- Stock Out
- Closing Stock
- Transaction Type
- Transaction Reference
- Transaction Date

**Final requirement:** every approved stock-related transaction must generate a corresponding
record in `medicine_stock_history`, ensuring accurate, traceable, and consistent inventory records
across all transactions.

## Test login

Local app at http://127.0.0.1:8001/login. The test account was given in chat and is not
stored here.
