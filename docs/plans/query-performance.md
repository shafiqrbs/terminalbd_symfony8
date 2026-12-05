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
2. Run steps 7 and 8 of `docs/sql/live-database-updates.sql` at a quiet hour
   (online; allow 10-20 min). Step 0 shows done = 1 for each index.
3. Deploy the code, `php bin/console cache:clear --env=prod`.

The code works with or without the indexes (only slower without), so the order
of 2 and 3 does not matter.

## Round 2 (2026-12-05)

Measured the same way (largest store / hospital, prod mode, median of 3), from
the round-1 result, with each slow page profiled per SQL statement
(`performance_schema` digests) before changing it.

| Page | Round 1 | Round 2 | What changed |
|---|---:|---:|---|
| HMS report process | 2,145 ms | 633 ms | no DISTINCT on the list, new index, dropdown plan |
| Account sales list (month) | 497 ms | 58 ms | filter dropdowns read by index probes |
| Medicine sales list `?page=2` | 327 ms | 21 ms | paging keeps the "today" default |
| Medicine sales-item list `?page=2` | 8,733 ms | 24 ms | same |
| All account cash (month) | 619 ms | 331 ms | list count filters the method column |
| Hand cash (day) | 419 ms | 294 ms | same |
| HMS invoice list (day) | 679 ms | 486 ms | doctor dropdown indexes |
| Business invoice form, customers (store 98, 6.5k) | 527 ms | 39 ms / 0 | id + name arrays, only on the distribution form |
| HMS test dropdown (`processPathologicalReports`) | 250 ms | 70 ms | index; sorted in PHP |

Changes:

- **Account sales dropdowns** (`getProcessModes`, `getCreatedUsers`): the
  distinct values of one column per store are read with `App\Tool\Service\SkipScan`,
  one `MIN(col) > previous` index probe per value, instead of grouping all
  677k rows of the store. Falls back to the old GROUP BY past 100 values.
  Checked on the 60 largest stores: identical results, 4.2 s -> 0.44 s in all.
  MySQL's own loose index scan, a recursive CTE and `GROUP_INDEX` hints were
  all slower.
- **Cash list count** (`AccountCashRepository::findWithSearch`): `e.transactionMethod IN (...)`
  instead of a join to `TransactionMethod` and `t.id IN (...)`; with the join
  MySQL did not use the date part of the index (143 ms -> 3 ms).
- **HMS report list**: paginated with `distinct => false` (one row per invoice
  line, no to-many join, so DISTINCT removed nothing); page query 0.89 s -> 0.15 s.
  A tie-break `ORDER BY ip.id` was tried and dropped: it made MySQL sort every
  line (1.2 s). Lines of one invoice can come out in a different order than
  before; that order was never defined.
- **HMS test dropdown**: fixed order by test code, sorted in PHP. An SQL
  `ORDER BY` there made MySQL switch to a 6x slower plan.
- **Medicine list paging**: `invoiceLists()` and `salesItemLists()` treated
  `?page=2` as a search and dropped the date; the request is now "empty" when it
  has only `page`, `sort`, `direction`. Page 2 of the default list is page 2 of
  today, as page 1 is.
- **Medicine sales search**: invoice, name, mobile, process and amount filters
  are bound parameters (they were pasted into the DQL: injection).
- **Business invoice new/edit**: customers are loaded only for the
  `distribution` form (the only template that lists them), as `id`/`name` arrays
  ordered by name, id (`CustomerRepository::findIdNameList`).
- **Date filters** in Business, Inventory, DoctorPrescription, Hospital
  admission/return and Restaurant raw SQL (27 queries): `YEAR()/MONTHNAME()/MONTH()`
  on the column replaced by `col >= start AND col < end`
  (`SqlDateRange::month/year`, new `monthNumber`). Every placeholder checked
  against its `bindValue`; sample queries return the same rows.
- **Indexes** (migration `Version20261207090000`, step 8 of the live SQL file, +36 MB):
  `hms_invoice_particular (hmsInvoice_id, particular_id)`,
  `hms_invoice (hospitalConfig_id, assignDoctor_id, invoiceMode)`,
  `hms_invoice (hospitalConfig_id, referredDoctor_id, invoiceMode)`.

Checked: rendered HTML of every measured page identical to round 1, except
the Medicine `?page=2` pages (now today's list, intended) and the HMS report
(same lines; invoice-line order within an invoice and the test dropdown order).
Mapping 342 valid, `lint:container` OK, schema diff empty for the new indexes.

## Business module (2026-12-05)

Store 98 (Business config 15, the largest: 16k invoices, 6.5k customers),
user 218. The 70 parameterless Business GET pages that do not write were
loaded once each, with the binlog checked (no writes). Routes that write on GET
were left out (screened by reading each action and the repository methods it
calls); see the list below.

Business tables are small (54k invoices in all), so the cost was in shared
tables and in loading every customer of the store:

| Page | Before | After | What changed |
|---|---:|---:|---|
| Accounting → Business → Sales receive | 2,863 ms, 19,474 queries | 669 ms, 19 queries | customer select fetch-joins its 3 inverse one-to-ones |
| Business store list | 658 ms | 70 ms | customers as id/name arrays |
| Business store ledger | 631 ms | 71 ms | same |
| Report → Sales DSR | 799 ms | 278 ms | same (executive list) |

- `CustomerRepository::withInverseOneToOnes()`: `Customer` has three inverse
  one-to-ones (account head, account vendor, medicine vendor), which Doctrine
  cannot lazy-load: 3 queries per customer. Used by every customer select box
  built with `EntityType` (7 forms: AccountSales Business / Medicine / Hotel,
  AccountOnlineOrder, Business InvoiceReturn and BusinessStore, Medicine
  Transfer).
- `CustomerRepository::findIdNameList()` for the store / store-ledger filters,
  the report executive lists and the invoice customer JSON (`invoiceCustomerSelectAction`).
- An index on `business_invoice (businessConfig_id, process, created)` was
  tried and not kept: 5-10 ms on these table sizes.

Checked: all 70 pages render the same HTML as before (CSRF tokens aside),
except the order of same-name customers (now by id) and the DSR executive list
(now by name; it had no order).

Open in Business:

- Sales receive is still 0.67 s: it hydrates and renders all 6.5k customers
  in a select. An AJAX search box (select2) would make it instant; a UI change.
- Monthly item summary renders a 34 MB page (products x days); SQL is 57 ms.
- Undated reports (Sales DSR, commission stock item, ...) sum or list the
  store's whole history; a default date range needs a decision.
- Report pages `product-vendor-stock-sales` and `product-brand-stock-sales-price`
  return 500: `productPurchaseStockSalesPriceReport()` does not exist.
- `/business/stock/all-stock-delete` deleted every product of the store on a
  plain GET, and `/business/stock-reset` rewrote every product's totals; both fixed 2026-12-05: POST only, CSRF token, confirm, `ROLE_DOMAIN`.
- All other Business GET routes that wrote (80, including per-record deletes,
  approvals and status toggles under `{id}` URLs, which the first screen
  skipped) now need the `write_guard` CSRF token: `App\Security\WriteRouteGuard`
  lists them, `public/assets/js/write-guard.js` (loaded by base.html.twig) adds
  the token to same-origin AJAX as `X-CSRF-Token` and turns clicks on plain
  links into token POSTs. Verified: all 80 refuse GET, bad header and bad POST
  token and pass with the real token; two real actions run end to end; the
  binlog showed no writes. A new route that writes on GET must be added to
  that list (or made POST-only).
- Not guarded on purpose: invoice edit (`/business/invoice/{id}/edit`) is the
  edit page; opening it sets an open invoice back to "Created" and re-applies
  its stock (the reopen-for-edit flow). It used to do that to Done/Delivered/
  Canceled invoices too, because the redirect to the show page ran after the
  process was changed; fixed 2026-12-05 (check moved first). The accounting
  purchase/sales create and update actions only write after a submitted form,
  which has its own CSRF token.

## Hospital module (2026-12-06)

Store 101 (hospital config 39, the largest: 83k invoices, 83k payments),
user 1197, MySQL buffer pool 4 GB for both runs (it was the 128 MB default
locally; see "Server" below). 113 pages: the 96 parameterless Hospital GET
pages that do not write, plus a 1-21 Nov copy of each list and report. PDF and
download routes were left out (they need wkhtmltopdf). Routes that write on GET
were left out after reading each action and the repository methods it calls:
111 of the 286 Hospital GET routes write (deletes, approvals, status toggles,
`/hms/invoice/new`); see "Open in Hospital".

Total for the 113 pages: **20.1 s -> 11.0 s (46% less).**

| Page | Before | After | What changed |
|---|---:|---:|---|
| HMS dashboard `/hms/` | 819 ms | 143 ms | payment and doctor-payment date indexes |
| Report → Sales summary (1-21 Nov) | 1,658 ms | 655 ms | same |
| Report → Sales summary (no dates) | 1,694 ms | 775 ms | same |
| Accounting → HMS → Sales | 1,040 ms | 462 ms | no tie-break sort, no DISTINCT |
| Invoice list (diagnostic) | 485 ms | 228 ms | doctor dropdowns from the index |
| Admission list | 510 ms | 177 ms | same |
| Prescription list | 363 ms | 114 ms | same |
| Report process → patient test | 492 ms | 228 ms | same |
| Admitted patients (1-21 Nov) | 351 ms | 38 ms | payment date index |
| Commission group / monthly commission | 251-407 ms | 16-31 ms | same |
| Sales details / discount details | 165-203 ms | 35-51 ms | same |
| Monthly cash | 138 ms | 13-17 ms | same |
| Doctor invoices (1-21 Nov) | 528 ms | 229 ms | doctor-payment index |

- **Indexes** (migration `Version20261208090000`, step 10 of
  `docs/sql/live-database-updates.sql`, +17 MB, about 1 s each locally):
  `hms_invoice_transaction (updated)` and `(created)`, and
  `hms_doctor_invoice (hospitalConfig_id, process, updated)`. Payments have
  no hospital column, so a dated total used to read every payment of the
  hospital through its invoices (83k); now it starts from the payments in the
  date range (4k across all hospitals for 1-21 Nov). The dashboard's doctor
  payment total: 232 ms -> 36 ms.
- **Doctor filter dropdowns** (`InvoiceRepository::getAssignProcess()`, on
  the invoice, admission, report-process and prescription lists, 2-3 per
  page): the distinct doctor ids come from the round-2
  `(hospitalConfig, doctor, invoiceMode)` index (~46 ms), then only those
  doctors are loaded. The GROUP BY joined the doctor row for every invoice.
  SkipScan was not used: 817 referred doctors on this store.
- **Accounting sales list** (`AccountSalesRepository::findWithSearch()`, used
  by the HMS, Medicine, Business, Restaurant, Hotel and general accounting
  sales lists): dropped `addOrderBy($sort)` after `ORDER BY e.id DESC`. id is
  unique, so the second column never changed the order (and `?sort=` had no
  effect before either), but it made MySQL sort every row of the store. The
  HMS and Medicine lists now page with `['distinct' => false]` (only to-one
  joins).

Checked: 105 of 113 pages render the same HTML as before (CSRF tokens and
error-page object ids masked). The other 8 (invoice, admission, prescription
and patient-test lists, dated and not) differ only in the order of doctors
with the same name in the referred-doctor dropdown (now by id; it was
whatever the sort produced). The binlog from the baseline to the end held
only the index DDL, the migration row and a browser session (not the
harness): no page wrote.

Open in Hospital:

- Sales summary still reads the hospital's whole payment history once
  (`InvoiceTransactionRepository::todaySalesOverview()` with no `$previous`,
  shown as the "total" row): ~0.46 s. Same method: the mode filter never
  applies (`$mode` is checked, `$modes` is passed) and the "today" branch
  binds `endDate` to the start date; left as is because fixing them changes
  the numbers.
- Doctor invoice lists (0.4-0.64 s): two whole-history `SUM(payment)` totals
  and KNP's DISTINCT count over the invoice join.
- Report process lists (0.6 s, 66 queries): count of every lab line of the
  hospital.
- Patient list: 4 queries per row (Customer's three inverse one-to-ones and
  `entity.sales is empty`), ~10 ms in all; a fetch-join on the paged list was
  not tried (it slowed paging in round 1).
- 111 GET routes write; the Business `WriteRouteGuard` does not cover them.
- Pages that return 500 (not speed): `/hms/accessories/` and
  `/hms/accessories-purchase/` (templates missing), `/hms/doctor/new`
  (`DoctorType.php:151` null category), `/hms/invoice-admission/particular-search`
  and `/hms/prescription/particular-search` (find with no id),
  `/hms/prescription/delete` (empty action).

## Still open, by impact

1. **POS write path.** `lastInsertCash()` still sums the store's whole cash
   head (0.23 s per sale); read it from `account_cash_flow_balance`. Customer
   balance and stock re-sums can apply the change instead of re-summing.
2. **Cash opening balance** (~0.26 s on hand cash / all account cash): sums all
   of the store's cash rows before the date; read it from the cash flow
   balance table.
3. **HMS report count** (0.54 s): counts every matching invoice line of the
   hospital when no date is given; a default date range would fix it, but that
   changes what the page shows, so it needs a decision.
4. **Session lock.** `PdoSessionHandler` with `lock_mode: 1` serialises a user's
   parallel AJAX requests.
5. **Leading-wildcard searches** (`LIKE '%x%'`) and interpolated SQL elsewhere
   (customer autocomplete ~115 ms on store 101; other modules' search filters).
6. **Server:** check live `innodb_buffer_pool_size` and turn on the slow query
   log (`long_query_time = 1`).

Measured and left alone: POS medicine search (22 ms), per-request user/store
load (3.6 ms, 5 queries), `account_purchase` dropdowns (small table).

Bugs found along the way (not changed): `productPurchaseStockSalesPriceReport`
inflates sums (joins all sales items per purchase item);
`MedicinePurchaseItemRepository::handleDateRangeFind` has the comparisons
reversed; `temporarySalesInsertManual` sets a stock's sold quantity to one
invoice's quantity; `Medicine/DefaultController.php:244` calls `getQuery()` on a
`Query`; `BusinessInvoiceRepository.php:438` binds a month name to `MONTH()`.
