# Query performance: plan, work done and measurements

Date: 2026-12-05. Database: local copy of live (`terminalbd_prod`, 522 tables,
43M rows, 15.6 GB, MySQL 8.0). Test stores: the largest in each module:
Medicine store 91 / global option 154 (675k sales, 750k cash rows), hospital 39
/ global option 101 (83k invoices, 74k customers).

## Why it was slow

1. **Missing composite indexes.** The big tables (`medicine_sales_item` 16.5M,
   `AccountCash` 5.6M, `account_sales` 5.3M, `medicine_sales` 5.2M) had only
   one-column foreign-key indexes. Every query filters by store plus a
   date / process / method, so MySQL read *all* of a store's rows (750k for the
   largest) for each one: 1-2 s per query, several per page.
2. **Every POS sale paid ~4 s of hidden reads.** Invoice-number listeners run
   `MAX(code)` for the month on each insert (account_sales 1.1 s,
   medicine_sales 1.0 s), `lastInsertCash()` re-sums the store's whole cash
   history (1.9 s), the customer balance and stock quantity are re-summed too.
3. **Functions on date columns** (`MONTHNAME(col) = .. AND YEAR(col) = ..`,
   `created LIKE 'Y-m-d%'`) stop MySQL from using any date index.
4. **Loops of full-history sums.** The monthly cash report ran one
   full-history SUM per day (31), the yearly one per month (12): 92 s.
5. **Doctrine query cache was per-request in prod** (`ArrayAdapter`), so every
   DQL query was re-parsed on every request.
6. **Lazy loading in list templates** (N+1): one query per row for related
   entities.

## Done in this round

| Change | Files |
|---|---|
| 24 composite indexes, online (`INPLACE, LOCK=NONE`), additive | `migrations/Version20261206090000.php`, `#[ORM\Index]` on 8 entities, step 7 of `docs/sql/live-database-updates.sql` |
| 23 `MONTHNAME()/YEAR()` filters rewritten as date ranges (`SqlDateRange`) | Accounting: AccountCash, Expenditure, Transaction, AccountProfit; Medicine: Sales, Purchase; Hospital: DoctorInvoice, InvoiceTransaction |
| Monthly / yearly cash report: opening balances in 2 queries instead of 31 / 12 (`openingBalanceGroupSeries()`) | `AccountCashRepository`, `TransactionController::monthlyAction/yearlyAction` |
| `openingBalance()` as native SQL with an optimizer hint (MySQL picked the wrong index; a hint for a missing index is only a warning) | `AccountCashRepository` |
| Hospital invoice search: `created` / `released` date `LIKE` → range (also fixes both sharing one `:created` parameter) | `Hospital/Repository/InvoiceRepository.php` |
| Sales-item list loads sale and medicine with the rows (71 → 46 queries) | `MedicineSalesItemRepository::salesItemLists()` |
| Hospital employee dropdown sorted by name (order was undefined) | `InvoiceRepository::getFindEmployees()` |
| Prod Doctrine query + result cache pools (`cache.system` / `cache.app`) | `config/packages/doctrine.yaml` |

New indexes: +2.5 GB (account_sales 0.9, AccountCash 0.6, medicine_sales_item
0.5, medicine_sales 0.35 GB). Build time locally 2.7 min in total.

## Results: pages (largest store, prod mode, median of 3 runs)

| Page | Before | After | Faster | Queries before → after |
|---|---:|---:|---:|---|
| Medicine dashboard | 36 ms | 39 ms | 0.9× | 26 → 26 |
| Medicine sales list (day) | 270 ms | 24 ms | 11.2× | 38 → 38 |
| Medicine sales list p2 (no date) | 540 ms | 327 ms | 1.7× | 39 → 39 |
| Medicine sales item list (day) | 334 ms | 31 ms | 10.8× | 71 → 46 |
| Hand cash (day) | 8.7 s | 419 ms | 20.7× | 13 → 13 |
| All account cash (month) | 9.2 s | 619 ms | 14.8× | 38 → 38 |
| Cash monthly (Nov) | 91.8 s | 443 ms | 207.3× | 41 → 13 |
| Account sales list (month) | 8.8 s | 497 ms | 17.6× | 13 → 13 |
| HMS invoice list (day) | 1.4 s | 679 ms | 2.1× | 12 → 12 |
| HMS report process | 2.9 s | 2.1 s | 1.3× | 68 → 68 |

Per POS sale (sum of the hidden reads in rows 18-21 below): **about 4.1 s
before, about 0.24 s after.**

## Results: queries (median of 5 runs, same SQL the code runs)

| # | Query | Before | After | Faster |
|---|---|---:|---:|---:|
| 01 | AccountCash day overview (cash page) | 1736 ms | 0.7 ms | 2481× |
| 02 | AccountCash opening balance (rewritten) | 1750 ms | 295.3 ms | 6× |
| 03 | AccountCash list page (25 rows) | 1949 ms | 126.4 ms | 15× |
| 04 | AccountCash list page count | 1672 ms | 2.1 ms | 796× |
| 05 | AccountCash daily head (MONTHNAME/YEAR) (rewritten) | 1753 ms | 6.2 ms | 283× |
| 06 | AccountCash monthly head (YEAR) (rewritten) | 1743 ms | 77.4 ms | 23× |
| 07 | AccountCash purchase/expense day | 1926 ms | 0.2 ms | 9628× |
| 08 | account_sales receive mode month | 1209 ms | 15.0 ms | 81× |
| 09 | account_sales customer balance (every sale) | 84 ms | 5.1 ms | 17× |
| 10 | account_sales customer outstanding | 1584 ms | 638.9 ms | 2× |
| 11 | medicine_purchase list month | 170 ms | 0.3 ms | 565× |
| 12 | medicine_purchase monthly (YEAR) (rewritten) | 159 ms | 11.4 ms | 14× |
| 13 | medicine top sales items month | 182 ms | 39.7 ms | 5× |
| 14 | hms_invoice list month | 296 ms | 252.4 ms | 1× |
| 15 | hms_invoice month total | 205 ms | 1.0 ms | 205× |
| 16 | Customer by mobile (POS) | 167 ms | 0.2 ms | 834× |
| 17 | Customer autocomplete prefix | 2 ms | 0.3 ms | 5× |
| 18 | POS: AccountCash lastInsertCash (cash) | 1930 ms | 226.7 ms | 9× |
| 19 | POS: account_sales MAX(code) month | 1057 ms | 1.7 ms | 622× |
| 20 | POS: medicine_sales MAX(code) month | 980 ms | 2.0 ms | 490× |
| 21 | POS: stock sales qty SUM | 69 ms | 2.3 ms | 30× |
| 22 | POS: stock purchase qty SUM | 1 ms | 1.5 ms | 1× |
| 23 | Android: sale by deviceSalesId | 1107 ms | 0.1 ms | 11067× |
| 24 | Sales list page 2 (no date) | 1694 ms | 0.5 ms | 3388× |
| 25 | Sales list count (no date) | 76 ms | 77.9 ms | 1× |
| 26 | account_sales process modes | 1514 ms | 155.0 ms | 10× |
| 27 | account_sales created users | 1305 ms | 178.7 ms | 7× |
| 28 | vendor balance (companyName) | 82 ms | 5.9 ms | 14× |
| 29 | Expenditure MAX(code) month | 12 ms | 11.2 ms | 1× |

## How it was checked

- **Same output:** every page's HTML was saved before the change and compared
  after: identical, except the hospital employee dropdown, now sorted by name.
  The monthly cash report (31 opening balances) is byte-identical.
- **Same numbers:** the new opening-balance code was compared with the original
  for the 6 largest stores × 4 months (every day, every month start, 4 method
  sets): 1,104 checks, 0 differences. Old vs new date-range SQL returns the same
  rows (hash compared).
- **No writes:** the binlog since the start shows only the index DDL and the
  migration row; the page runs used a mock session store.
- `php bin/validate-mapping.php`: 342 valid, 0 errors. Doctrine's schema diff
  does not list any of the new indexes.

## Deploy

1. Back up; check about 3 GB free disk.
2. Run step 7 of `docs/sql/live-database-updates.sql` at a quiet hour (online;
   allow 10-20 min). Step 0 shows done = 1 for each index.
3. Deploy the code, `php bin/console cache:clear --env=prod`.

The code works with or without the indexes (only slower without), so the order
of 2 and 3 does not matter.

## Next rounds (not done yet), by impact

1. **POS write path.** `lastInsertCash()` still sums the store's whole cash
   head (0.23 s per sale, was 1.9 s); read it from `account_cash_flow_balance`
   instead. `updateCustomerBalance()` and the stock quantity re-sums can apply
   the change (delta) instead of re-summing. Several `flush()` calls per sale
   can be merged.
2. **Per-request overhead.** `User` (10) and `GlobalOption` (16) have
   inverse-side one-to-one associations, which Doctrine cannot lazy-load: each
   costs a query whenever the entity is loaded. Measured page totals are 12-46
   queries, so this matters less than expected; still worth caching GlobalOption
   and its configs per store.
3. **Session lock.** `PdoSessionHandler` with `lock_mode: 1` serialises a user's
   parallel AJAX requests. Release the session early in read-only actions.
4. **Hospital report-process page** (2.1 s): `processPathologicalReports()`
   groups all 733k invoice particulars of the store on every view; give it a
   date bound.
5. **Undated list pages** (`?page=2` with no date) count and sort the store's
   whole history: the sales-item list takes 8.6 s. `invoiceLists()` defaults to
   today only when the request is empty; keep the default date on paging.
6. **Remaining `MONTHNAME()/YEAR()/DATE_FORMAT()` filters** in Business (17),
   Inventory (7), DoctorPrescription (5), Hospital admission (6): smaller
   tables; same `SqlDateRange` rewrite.
7. **Leading-wildcard searches** (`LIKE '%x%'`) on customer name/mobile and
   invoice numbers: switch to prefix search or a FULLTEXT (ngram) index. Many of
   them interpolate user input into SQL/DQL (an injection risk too): bind them.
8. **Full-tenant loads:** Business invoice new/edit loads every customer of the
   store as entities; Inventory `SalesItem findAll()` (also cross-tenant).
9. **Server:** local `innodb_buffer_pool_size` is 128 MB for 15.6 GB of data;
   check the live value (aim for 50-70% of RAM on a DB-only server) and turn on
   the slow query log (`long_query_time = 1`) to find what this round missed.

Bugs found along the way (not changed): `productPurchaseStockSalesPriceReport`
inflates sums (joins all sales items per purchase item);
`MedicinePurchaseItemRepository::handleDateRangeFind` has the comparisons
reversed; `temporarySalesInsertManual` sets a stock's sold quantity to one
invoice's quantity; `Medicine/DefaultController.php:244` calls `getQuery()` on a
`Query`; `BusinessInvoiceRepository.php:438` binds a month name to `MONTH()`.
