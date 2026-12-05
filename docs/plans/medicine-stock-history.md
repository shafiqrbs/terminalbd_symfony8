# Plan: fill and use `medicine_stock_history`

Created 2026-12-05. Status: **steps 1–4 done (2026-12-05, uncommitted). Open: full backfill run (owner's call), transfers, app-wide UTC timestamps.**

## Decisions (owner, 2026-12-05)

1. **Ledger per product.** One running chain per `MedicineStock`, so closing always equals
   `remainingQuantity`. `wearHouse` stays empty until transaction lines get a warehouse.
2. **Write the row when stock moves**, not at approval. The row uses the same rule the stock
   total uses: purchase lines count only once the purchase is `Approved`, adjustments only once
   `Approved`, and sales, returns and damage as soon as they're added. When a line is edited or
   deleted, a difference row or reversal row is written; rows are never deleted.

## Step 1: what was built

- `MedicineStockHistoryRepository`:
  - `record($stock, $process, $sourceLine)`
  - `recordedNet($sourceLine, $process)`
  - `recordReversal($stock, $process, $net)`
  - `findLastForStock()`
  - process constants: `purchase`, `purchase-return`, `sales`, `sales-return`, `damage`,
    `adjustment`, `transfer`, `reconcile`.
- Each write runs in `wrapInTransaction`, under `SELECT … FOR UPDATE` on `medicine_stock`
  (refresh with `PESSIMISTIC_WRITE`). The difference is computed inside the lock. Calling
  `record()` twice writes nothing the second time, so there are no duplicates.
- Opening = the previous row's closing. For the first row, opening = `remainingQuantity` minus
  this movement. If stock changed outside the ledger (the legacy 2.8 app on the same DB, the
  `MedicineStockController` full recalculation), a `reconcile` row closes the gap first, so
  closing = `remainingQuantity` always holds.
- Rows the writer creates are detached after commit. Otherwise deleting their source line later
  in the same request makes Doctrine's flush fail.
- Migration `Version20261205000000`: the 9 source, warehouse and user FKs changed from CASCADE to
  `ON DELETE SET NULL`, so deleting a line keeps its ledger rows. Applied to local
  `terminalbd_prod` with `migrations:execute` (the table itself had been created outside
  migrations; `Version20261201000000` shows as not migrated). Mapping check: 340 valid,
  0 errors.
- Tested on real rows inside rolled-back transactions, all passing: first row, no duplicate,
  edit difference, drift reconcile, delete plus reversal with SET NULL, chain continuity,
  unapproved purchase writes nothing, approved purchase plus bonus, signed minus adjustment,
  wrong source type rejected. The test scripts were in the session scratchpad and weren't kept.

## Step 2: what was built (central hook, not per controller)

A search found about 60 call sites that change Medicine stock. Besides the Medicine controllers,
there is the mobile sync API (`Report/AppsApiRepository`), Hospital `PurchaseController` and
`MedicineStockController`, and bulk paths in the Medicine repositories. Hooking each one would
be fragile, so step 2 uses two central points instead of the per-controller pattern below:

1. `App\Medicine\EventListener\MedicineStockHistoryListener` (Doctrine `onFlush`, registered in
   `config/services.yaml`) queues every inserted, updated or deleted purchase line, sales line,
   sales return, purchase-return line, damage and adjustment under its medicine. A `process`
   change on `MedicinePurchase` (approve or reverse) queues all its lines. For a deleted line it
   reads `recordedNet()` before the delete. It writes nothing itself.
2. `MedicineStockRepository::remainingQnt()`, which every ORM stock path ends in, now sets the
   total, flushes and calls `syncStock()` with that medicine's queue, all in one
   `wrapInTransaction`. With nothing queued it only adds a `reconcile` row if needed.
3. Two paths update stock with raw SQL after flushing their sales lines through the ORM:
   - POS `MedicineSalesItemRepository::temporarySalesInsert()`;
   - Android `MedicineSalesRepository::insertApiSalesManual()`.

   Each now calls `syncQueued($stockIds)` in the same transaction as its SQL update.

The writer batches all of a medicine's movements under one lock with one gap check, so a second
line in the same flush isn't mistaken for drift. The adjustment rule follows
`adjustmentStockItemUpdate()`, which counts every adjustment whatever its process.

Not covered, so these show up as `reconcile` rows on the next recalculation:
- pure-SQL paths: `temporarySalesInsertManual` (caller commented out),
  `updateRemainingQuantityReset`, the monthly and yearly ledger report SQL, Excel import;
- DQL bulk deletes;
- the legacy 2.8 app.

Step 2 tests: real rows, rolled-back transactions, all passing.
- sales line add (−3), recalculating again (no row), edit 3→5 (−2), delete (+5 reversal),
  chain continuous;
- approving real purchase #641697 (11 lines: purchase rows = qty + bonus, chains end at stock);
- approving adjustment #73734;
- the POS `temporarySalesInsert()` raw-SQL path (one −4 row ending at the new total);
- listener queue empty afterwards; mapping 340 valid; `lint:container` OK.

Browser smoke test (2026-12-05, local app on :8001, test account, tenant "New Alshefa
Pharmacy Ltd", medicine 1160469 "Liquid Savlon Hand Wash pump All 500ml"):
- POS sale of 5 (invoice 5895018): `sales 26 → −5 → 21`;
- damage 8189 of 1: `damage 21 → −1 → 20`;
- deleting it: `damage 20 → +1 → 21`, with the original row kept and its link set to NULL;
- adjustment 82631, Plus 2: nothing written at create, `adjustment 21 → +2 → 23` on approval;
- every closing equals `remainingQuantity`, `createdBy` is filled, no reconcile rows, no
  4xx or 5xx responses.

Purchase approval was tested in scripts only. One side effect: an empty draft purchase 641716
was created by a stray GET `/medicine/purchase/new` during the first page load (that action
creates a record on GET). It couldn't be reproduced; it is still in the local DB.

The Android `insertApiSalesManual()` hook uses the same code shape as the POS path, but it was
not run, because it needs an Android process payload. Calling `record()` by hand after a stock
recalculation now writes nothing, because the hook already did.

**Step 2 hook pattern (original idea, superseded by the above; kept for one-off use):** after `updateRemovePurchaseQuantity()` / `stockAdjustment()`, call
`record()`. For a delete: `$net = recordedNet($line, …)` → remove and flush → recalculate stock
→ `recordReversal($stock, …, $net)`. To make the stock update and the row atomic, wrap the
whole action in `$em->wrapInTransaction()`; the writer nests inside it.
For purchases, hook `approvedAction` (lines count from then on) and the purchase reverse path,
not item add.

**Requirements:** `docs/plans/medicine-stock-history-spec.md`. Read it first: where this plan
and the spec disagree, the spec wins. It requires:
- rows only after approval;
- opening = the previous row's closing for the same product and warehouse;
- closing = `medicine_stock.remainingQuantity`;
- no duplicates;
- one DB transaction with locking.

## Step 3: what was built (backfill)

`bin/console app:medicine:stock-history:backfill`. It's a dry run unless `--execute`; give
exactly one of `--config=ID`, `--stock=ID` or `--all`; also `--limit=N`, and `-v` prints one
line per medicine. The logic is in `MedicineStockHistoryRepository::backfillStock()`.

- Only medicines with **no ledger rows yet**; others are skipped, so the chain never runs out
  of order. Each medicine has its own transaction under `SELECT … FOR UPDATE` on
  `medicine_stock` (the same lock the live writer takes), and the "no rows" check is repeated
  inside it.
- It replays, in date order:
  - an `opening` row from `MedicineStock.openingQuantity`;
  - approved purchase lines (qty + bonus);
  - sales lines, sales returns, purchase-return lines, damages and adjustments (signed);
  using the same rules as the stock totals.
- If the replay doesn't end at `remainingQuantity`, one `reconcile` row (dated now) closes the
  gap. Rows link to their source lines, so a later edit of an old line writes only the
  difference.
- Legacy `0000-00-00` dates fall back to the parent or `updated` date, then the medicine's
  created date. Rows are inserted with DBAL, 500 per INSERT.

Measured locally on 2026-12-05:
- Tenant 91 (17,073 medicines) dry run in 66 s: 16,041 would be written, 1,031 empty, 1 skipped,
  **2,404,778 rows**. Only **22 need a reconcile row** (total |gap| 335.12). The largest,
  #31032 (+160), has a stale stored `salesReturnQuantity` with no sales-return lines behind it.
- Whole DB: about **21.7 M source lines** (17.9 M sales, 3.6 M approved purchase lines,
  37 k sales returns, 59 k adjustments, 7.5 k damages, 1.3 k purchase returns) across 62
  tenants and 663 k medicines, so a full run is ~22 M rows, likely several GB with the 11 FK
  indexes.
- Written: tenant 91, first 200 medicines (`--limit=200 --execute`, 40,421 rows, ~4 s).
  Verified: 0 chain breaks, 0 arithmetic errors, every chain ends at `remainingQuantity`,
  dates in order, no duplicate source links, no zero dates. The live writer continues these
  chains correctly (rolled-back test: editing an old backfilled sales line +1 wrote one −1
  row; a new sale wrote −2).
- For a full run: tenant by tenant (`--config`), off-peak; the per-medicine locks are short.

## Step 4: what was built (ledger report)

Medicine → Manage Stock → **Stock Ledger** (`medicine_stock_ledger`, `/medicine/stock/ledger`,
`MedicineStockController::stockLedgerAction`, `ROLE_MEDICINE_STOCK`, template
`Medicine/MedicineStock/ledger.html.twig`, CSS section "Medicine stock ledger" at the end of
`theme-modern.css`).
- Filters (GET): `stock` (select2 picker on `medicine_stock_search`; choosing a medicine
  submits), `startDate`, `endDate`, `process`. The medicine must belong to the user's
  MedicineConfig; every query is also scoped by `medicineConfig`.
- Header: opening stock at the period start, stock in, stock out, closing stock at the end. In
  and out follow the type filter; opening and closing follow the whole chain.
- Table, 50 rows a page, oldest first (chain order): date, type badge, reference linked to
  the sales, purchase, sales-return or purchase-return show pages (all checked read-only),
  opening, in, out, closing, price, user. Deleted sources show as "Source deleted".
- The queries are `ledgerQuery()` / `ledgerSummary()` in the repository (DQL, bound
  parameters).
- Checked in the browser on 2026-12-05:
  - #31032: 341 rows, opening 0 / in 6,692 / out 6,246 / closing 446 = current stock; the
    reconcile row is last;
  - the 2021 + sales filter gave 60 rows;
  - the Savlon item shows its 4 live rows;
  - another store's medicine (#44) is refused;
  - the empty state works and the picker submits;
  - fields and buttons are 30px; the menu link is present.

**Found while testing (app-wide, not from this work):** PHP runs with `date.timezone = UTC`,
so every record the Symfony 8 app writes, including today's sales lines and live ledger rows,
is stored in UTC. Legacy data and MySQL `NOW()` are local time (UTC+6), so live rows show 6
hours early next to backfilled rows. Fixing it means setting the app's time zone, which
affects every module, so it is the owner's decision.

## Conflicts with the spec (found 2026-12-05; 1 and 2 decided above, 3 open)

1. **Warehouse versus product.** `MedicineStock.remainingQuantity` is one total per medicine,
   not per warehouse. No transaction line (purchase, sales, return, damage, adjustment,
   transfer item) has a warehouse field. Per-warehouse stock only exists in
   `MedicineStockHouse` (2,411 rows, 2 warehouses), which is maintained by hand through
   `StockHouseController` stock-in/stock-out and is not linked to transactions. A ledger
   "per product and warehouse" can't also have closing = `remainingQuantity` unless every
   row uses one default warehouse, or warehouses are added to the transaction lines.
2. **Approval timing.** Stock moves **before** approval in most flows:
   - sales item add (`SalesController` ~306);
   - purchase item add (`PurchaseController` ~714);
   - transfer item add (`MedicineTransferController` ~187, which reuses the
     `purchase-return` total);
   - damage create (`MedicineDamageController` ~92).

   Only adjustment moves stock at approval (`StockAdjustmentController::approvedAction` →
   `stockAdjustment()`). While unapproved drafts exist, `remainingQuantity` already includes
   them, so a history row written at approval can't satisfy closing = `remainingQuantity`.
   This holds unless (a) stock moves to approval, which changes live behaviour, or (b) the
   history row is written when the stock moves.
3. **Transfers** go to a `Customer` (another branch), not to a warehouse, so there is no
   destination side in this tenant's stock. Also, `MedicineTransferItem` is **not counted in
   `remainingQuantity` at all**: the transfer screen recalculates the purchase-return total,
   which only sums `MedicinePurchaseReturnItem`. Transfers don't move stock today, so don't
   hook `transfer` until this is decided, or every transfer row would be cancelled by a
   reconcile row. **Still open.**

Approval actions: `PurchaseController::approvedAction` (needs process `Complete`),
`SalesController::approvedAction`, `MedicinePurchaseReturnController::approveAction`,
`SalesReturnController::approveAction` / `approveInvoiceAction`,
`MedicineDamageController::approvedAction`, `StockAdjustmentController::approvedAction`,
`MedicineTransferController::approveAction`. The bulk paths in `DefaultController`
(~292 and ~309) also approve sales and purchases.

Row counts (local DB, 2026-12-05): 58,609 adjustments, 8 transfers, 0 history rows.

## Where things stand

- `App\Medicine\Entity\MedicineStockHistory` was added in commit 43089bca1. It copies
  `App\Business\Entity\BusinessStockHistory`. The `medicine_stock_history` table exists in
  the local database.
- `MedicineStockHistoryRepository` is empty. **No code writes to the table yet**, and no
  report reads from it.
- Medicine stock is currently kept as running totals on `MedicineStock`. Each controller
  calls `MedicineStockRepository::updateRemovePurchaseQuantity($stock, $fieldName)`, which
  recalculates one total (`sales`, `sales-return`, `purchase-return`, `damage`, or purchase
  when no name is given), then calls `remainingQnt()`. No record of individual movements is
  kept, so there is no ledger.

## Goal

Each stock movement writes one history row with its opening, change and closing quantities,
so the Medicine module gets an item ledger and a daily or monthly stock report, as Business has.

## Steps

### 1. Repository writer (`MedicineStockHistoryRepository`)

Port these methods from `BusinessStockHistoryRepository`:

- `getItemOpeningQuantity(MedicineStock $item)`: `SUM(quantity)` of the item's existing rows.
- `openingInsertQuantity(MedicineStock $item)`: one `process = 'opening'` row from
  `MedicineStock::openingQuantity`, inserted or updated.
- `processStockQuantity($sourceItem, string $process)`: one row per movement. Map the
  source item and the sign for each process:

  | process | source entity | stock link | `quantity` sign | type column set |
  |---|---|---|---|---|
  | `purchase` | `MedicinePurchaseItem` | `medicineStock` | + (plus bonus into `bonusQuantity`) | `purchaseQuantity` |
  | `purchase-return` | `MedicinePurchaseReturnItem` | verify | − | `purchaseReturnQuantity` |
  | `sales` | `MedicineSalesItem` | `medicineStock` | − | `salesQuantity` |
  | `sales-return` | `MedicineSalesReturn` | `medicineStock` | + | `salesReturnQuantity` |
  | `damage` | `MedicineDamage` | `medicineStock` | − | `damageQuantity` |
  | `adjustment` | `MedicineStockAdjustment` | `medicineStock` | ± (plus `bonus`) | `adjustmentQuantity` |
  | `from-transfer` / `to-transfer` | `MedicineTransferItem` | verify | − / + | `transferQuantity` |

  Set `openingQuantity` to the running total before the movement and
  `closingQuantity = openingQuantity + quantity`.
- `processReverse*()` methods that delete rows by source link (`purchaseItem`, `salesItem`, …)
  when a document is reversed or deleted. Use DQL parameters, not string interpolation.

**Do not copy these Business bugs:**
- The Business `sales-return` branch writes `+quantity` but puts `-quantity` into
  `salesQuantity` and never sets `salesReturnQuantity`.
- `getStockHistoryLedger()` puts `$process`, `$startDate` and `$endDate` straight into SQL,
  which allows SQL injection. Bind them as parameters.
- Signed values are built as strings (`"-{$qty}"`). Use numbers instead.

### 2. Hook the writer into the controllers

Call the writer right after each existing `updateRemovePurchaseQuantity` / `stockAdjustment`
call, where the source document is approved or reversed. The calls are at these places:

| Controller | Lines (2026-12-05) | process |
|---|---|---|
| `PurchaseController` | 714, 772, 1190 | purchase / reverse |
| `InstantPurchaseController` | 192 | purchase |
| `MedicinePurchaseReturnController` | 185, 234, 266 | purchase-return |
| `SalesController` | 306, 342, 358, 371, 387, 644 | sales / reverse |
| `SalesReturnController` | 163, 234, 261, 329 | sales-return |
| `MedicineDamageController` | 92, 213 | damage |
| `StockAdjustmentController` | 142 | adjustment |
| `MedicineTransferController` | 187, 232, 264 | transfer |
| `MedicineStockController` | 773–777 | full recalculation; **do not** write rows here |

Hooking each controller is better than hooking inside `updateRemovePurchaseQuantity`. That
method recalculates totals from aggregates and never receives the source line item.

Before hooking a call, check whether it runs once per approval or on every edit or save.
History rows must be written once per real movement. The Medicine `EventListener` classes
(9 of them) may also change stock. Check them.

### 3. Backfill (optional, do it separately)

Add a console command, `app:medicine:stock-history:rebuild --config=ID`, that replays a
tenant's approved purchases, returns, sales, damages, adjustments and transfers in `created`
order. **Use a console command, not a GET route** (see the memory note on GET routes that
write). Dry-run by default.

### 4. Reports

Port `openingDailyQuantity`, `monthlyStockLedger` and `getStockHistoryLedger` with bound
parameters. Add a Medicine item-ledger page that follows the admin theme design system.

## Verification

- For one test tenant: after each kind of movement, the item's `SUM(quantity)` in history
  should equal `MedicineStock::remainingQuantity`.
- Reversing a document removes its rows, and the sum still matches.
- `doctrine:schema:validate` shows no new mapping errors (see the entity update rules:
  additive only, never `schema:update --force`).

## Open questions

- Which stock links `MedicinePurchaseReturnItem` and `MedicineTransferItem` use (not checked yet).
- Does transfer need a warehouse (`wearHouse` → `MedicineParticular`) on both sides?
- Should a backfill run for existing tenants, or should history start from the deploy date?
