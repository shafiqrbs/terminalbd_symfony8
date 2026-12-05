# AccountCashFlow: plan

Created 2026-12-05. Status: **built and tested locally on 2026-12-05 (see "What was built");
backfilled for stores 154, 303 and 86 only. Spec: `account-cash-flow-spec.md`.
Open items at the end.**

"What exists today" below describes `AccountCash` as found before this work.

## What exists today

### The cash ledger: `AccountCash` (table `AccountCash`, ~5.65 M rows locally)

- Entity: `src/Accounting/Entity/AccountCash.php`. Repository:
  `src/Accounting/Repository/AccountCashRepository.php` (1,277 lines).
- One row per money movement for a business (`globalOption`):
  - `debit` = money in, `credit` = money out, `balance`, `processHead`, `accountRefNo`,
    `content`, `created`, `updated`;
  - links to `transactionMethod` (1 cash, 2 bank, 3 mobile, 4 rare), `accountBank`,
    `accountMobileBank`, `accountHead`, `branches`, `createdBy`, `toUser`.
- Each row points to the document that caused it (most are one-to-one): AccountSales,
  AccountPurchase, AccountPurchaseReturn, AccountSalesReturn, AccountSalesAdjustment,
  AccountJournal, AccountBalanceTransfer, AccountLoan / AccountLoanLedger, Expenditure,
  PaymentSalary, PettyCash, AccountConditionLedger, InvoiceModule.
- Local `processHead` counts:

  | processHead | rows |
  |---|---|
  | Sales | 5,605,104 |
  | Purchase | 504,596 |
  | Expenditure | 259,430 |
  | Journal | 30,117 |
  | BalanceTransfer | 18,990 |
  | Purchase-Commission | 526 |
  | Loan | 412 |
  | PurchaseReturn | 59 |
  | SalesReturn | 9 |

- By transaction method: cash 6.14 M, bank 226 k, mobile 56 k, method 4: 7 rows, no
  method: 1 row.

### How rows are written

- Writers are in `AccountCashRepository`: `insertSalesCash`, `insertPurchaseCash`,
  `insertAccountCash` (journal), `balanceTransferAccountCash`, `insertExpenditureCash`,
  `insertLoanCash`, `insertSalaryCash`, `insertPettyCash`/`Return`,
  `insertAccountPurchaseReturnCash`, `insertSalesCashReturn`, `insertOnlineOrderCash`,
  `insertPurchaseCommission`, `insertAccountConditionCash`, `insertDoubleEntry`,
  `dmsInsertSalesCash`, `closingInsertCash`, `resetSalesCash`.
- They're called from about 30 places: Accounting controllers and repositories, plus the
  purchase controllers in Business, Hospital, Inventory and Medicine, DoctorPrescription
  expenditure, and `Report/Repository/AppsApiRepository`. The legacy Symfony 2.8 app writes
  the same table.
- Reversal: `accountCashReverse()` **deletes** rows with DQL built from interpolated
  strings, so there's no audit trail.

### The Cash Flow report

- Route `accounting_report_cash_flow` (`/cash-flow`), `ReportController::cashFlowAction`,
  template `Report/Accounting/Cash/cashFlow.html.twig`, menu `templates/Report/menu.html.twig`.
- Data:
  - `findWithSearch()` returns every matching row with no pagination;
  - `cashOverview()` gives debit/credit totals plus `openingBalance()` (all debit − credit
    up to the day before the start date);
  - transaction methods 1–4.
- Balance Sheet, Trial Balance, Monthly Profit and Yearly Profit are copies of this action
  rendering the same cash-flow template. They're placeholders, not real reports.

## Problems found (to weigh against the spec)

1. **`balance` isn't a running balance.** `lastInsertCash()` returns
   `abs(SUM(debit) − SUM(credit))` for the same **processHead** (and bank/mobile account),
   not for the cash account. The `abs()` also flips negative balances, so stored `balance`
   can't be trusted; reports already ignore it and sum debit − credit.
2. **Whole numbers only.** `debit`/`credit`/`balance` are `decimal(10,0)`, so fractions are
   lost and the maximum is 9,999,999,999.
3. **Report dates use `updated`, not `created`.** Both the period filter and the opening
   balance use `updated`, so editing an old row moves it into today's figures.
4. **Bad dates.** Locally, `created` ranges from year 0005 to 9760, and there's a
   `0000-00-00` row.
5. **Deletes instead of reversal rows** (see above), and the delete DQL interpolates ids
   into the query string.
6. **No paging** on the cash-flow list: a busy store's full period loads at once.
7. **No row locking or transaction** around "read last balance, then insert", so
   concurrent writes can compute the same balance.
8. **Timestamps:** the Symfony 8 app runs with `date.timezone = UTC`, while legacy data is
   UTC+6 (see `docs/plans/medicine-stock-history.md`).

## Lessons from the Medicine stock ledger (reuse)

- Write the history centrally (repository method plus a Doctrine `onFlush` listener)
  rather than editing ~30 call sites.
- Idempotent rows: delta = source contribution − already recorded; reverse with a new row,
  never delete.
- Lock the account's row (`SELECT … FOR UPDATE`) inside the same transaction.
- A `reconcile` row covers changes made outside the ledger (legacy app, raw SQL).
- Backfill as a console command with a dry run (not a GET route).
- Ledger page: KnpPaginator, 50 per page, store-scoped, theme CSS in `theme-modern.css`.

## Findings from the Cash Overview page (store 154, 2026-12-05)

The owner's screenshot of `/accounting/transaction/cash-overview` (2026 range) shows method
totals that don't match the per-account totals. Checked against `AccountCash`:

| Method | Method closing | Sum of sub-accounts | Gap | Cause |
|---|---|---|---|---|
| Bank (2) | 302,375 | 295,693 | 6,682 | 9 Sales rows with method 2 and no `accountBank` |
| Mobile (3) | 368,130 | 64,659 | 303,471 | 417 Sales rows with method 3 and no `accountMobileBank` (303,138), plus 1 row on mobile account 30, which isn't in this store's list (333) |

Also: 2 rows have method 3 with an `accountBank` set, and 2 have method 1 with one; they count
under the bank account on the overview page but under another method in the totals. So the
"sub-account" is missing or contradictory on some rows, and the new ledger has to decide
where those go.

Mapping used here and below: **Account = transaction method** (1 Cash, 2 Bank, 3 Mobile,
4 Cash on Delivery); **Sub-Account = `accountBank` for method 2, `accountMobileBank` for
method 3**, none for Cash.

## Decisions

Decisions 1, 3, 4 and the source come from the owner (2026-12-05); the rest were made while
building and are recorded here.

1. **Ledger key** `(store, ledgerKey)`: `1` Cash, `2:<bank>` bank account, `3:m<id>` mobile
   account, `3:b<id>` a mobile wallet kept in `account_bank`, `2:0` / `3:0` Unassigned,
   `<method>` for other methods, `0` no method. **Cash sub-account (owner):** Cash entries
   carry the store's default Cash account (`account_bank` with `method_id = 1` and
   `isDefault = 1`) in `accountBank_id`; without one the Cash ledger shows as "Unassigned".
   Cash stays one ledger per store either way, so ticking a default later doesn't split its
   history. The Default tick is one per store across all methods
   (`AccountBankRepository::setupDefault()`); locally only 4 of 98 stores have a default Cash
   account, and store 154's (id 191) isn't ticked.
2. **Source (owner: "Source data from AccountCash"):** every ledger row comes from one
   `AccountCash` row (`accountCashId`, a plain column without a foreign key, so it still names
   the source after the row is deleted).
3. **Scope (owner):** every `processHead`; Purchase, Sales, Sales Return and Expense were built
   and tested first. `transactionType` normalises it: `Expenditure` → `Expense`, and Journal
   rows whose `journalSource` starts with `Sales-Return-` → `SalesReturn` (that's how Medicine
   sales-return refunds reach `AccountCash`).
4. **Unassigned (owner):** bank/mobile rows with no account go to `2:0` / `3:0`.
5. **Contra account (owner: "with contra account"):** `contraType`, `contraId`, `contraName`
   (name at the time of writing): customer for Sales and Sales Return, vendor for Purchase and
   Purchase Return (medicine, account, inventory or hospital vendor, the first one set),
   expense category for Expense (expense head if there's no category), the other side's
   bank / mobile / method for Balance Transfer, and the other head for Journal.
6. **Receive / Payment** = `AccountCash.debit` / `credit`. Amounts are `decimal(16,2)`.
7. **Idempotent writes:** for each source, wanted = its `debit − credit` in its ledger,
   recorded = the sum of its ledger rows per ledger; only the difference is written
   (`entry` the first time, `adjust` after an edit or a move to another account, `reversal`
   after a delete). Rows are never updated or deleted, except by an accounting reset, which
   wipes the store's `AccountCash` and so also its ledger (`resetStore()`).
8. **Same transaction, locked:** the Doctrine listener writes in `postPersist` /
   `postUpdate` / `postRemove`, which run after the SQL and before COMMIT. Each ledger has one
   `account_cash_flow_balance` row (current closing, last row); the writer locks it with
   `SELECT … FOR UPDATE` on its unique key, a single record lock, in a fixed order. Tested: a
   second writer waits for the first and then reads the right opening. Locking the last ledger
   row instead would need range (gap) locks, which can deadlock under REPEATABLE READ.
9. **No opening lump:** a ledger touched for the first time is replayed from its whole
   `AccountCash` history in id order, so every ledger starts at 0 and each row's opening is
   the previous row's closing. The backfill does the same for whole stores.
10. **Rows with net 0** (no debit and no credit, or equal) aren't written: they move nothing.
11. **Dates:** `transactionDate` = `AccountCash.created` (dates before year 1000 become NULL).
    Ledger order is entry order (`id`); the period figures on the page are by date.

## What was built (2026-12-05)

- `src/Accounting/Entity/AccountCashFlow.php`, `AccountCashFlowBalance.php`; migration
  `Version20261205120000` (two new tables only; applied locally). Mapping: 342 valid, 0 errors.
- `src/Accounting/Repository/AccountCashFlowRepository.php`: `syncSources()` (the writer),
  `deleteCash()` / `deleteQuery()` (bulk DQL deletes with reversal), `replay()`,
  `backfillStore()`, `driftedSources()`, `checkStore()`, `summary()`, `ledgerQuery()`.
- `src/Accounting/EventListener/AccountCashFlowListener.php` (registered in
  `config/services.yaml`): inserts, updates and deletes of `AccountCash`, and `AccountCash`
  rows the database deletes by cascade when a sales, purchase, expense, journal, transfer,
  loan, salary, petty-cash, adjustment or condition document is removed.
- All 26 DQL `DELETE … AccountCash` sites (Accounting, Business, DoctorPrescription,
  Hospital) now go through `deleteQuery()`; the POS / Android sales path in
  `MedicineSalesRepository`, which re-inserts `AccountCash` with raw SQL, calls
  `syncSources()`; both accounting resets call `resetStore()`.
- Command `app:accounting:cash-flow` (`--store` / `--all`; backfill by default,
  `--reconcile`, `--check`; dry run unless `--execute`).
- Page Accounting → Cash → **Cash Flow Ledger** (`/accounting/transaction/cash-flow-ledger`):
  method-wise summary, account and sub-account ledgers (opening, receive, payment, closing for
  a period), and one account's rows with contra account, 50 per page, store-scoped.
  The **Ledger** button opens that account's ledger in a pop-up (`dialogModal`, loaded by
  AJAX with `modal=1`; paging is one delegated AJAX handler, so it never reloads the page);
  ctrl/cmd-click still opens the full page. With a type filter the totals count that type
  only and a note explains that opening/closing are the account's running balance. The
  rows partial `_cashFlowLedgerBody.html.twig` is shared by the page and the pop-up.

### Verified locally

- Backfilled stores 154 (748,573 rows, 58 s), 303 and 86. `--check`: every ledger's balance
  row = last row = sum of rows = `AccountCash` total. No break in the opening/closing chain,
  no row where closing ≠ opening + debit − credit. `--reconcile`: 0 differences.
- The page's 2026 figures for store 154 equal the Cash Overview screenshot exactly (Cash
  855,715, Bank 302,375, Mobile 368,130, total 1,526,220), with the Unassigned gaps as rows.
- All four types present with contra accounts: Sales → customer, Purchase → vendor,
  Expense → expense category, Sales Return → customer (store 303: 3,157 rows).
- Live test (scratch script, all in one rolled-back transaction): insert → entry; re-flush →
  nothing; edit → adjust; move account → −/+ on both ledgers; delete → reversal; new ledger;
  `deleteCash`; two rows in one flush; cascade delete of an Expenditure;
  `accountCashReverse()`; check and reconcile clean afterwards. Lock test with two processes.

## Open

- **Full backfill** of all stores (~5.65 M rows, roughly 7–8 minutes at the measured rate) is
  the owner's call: `bin/console app:accounting:cash-flow --all --execute`. Until a store is
  backfilled, its first live write replays each ledger it touches (slow once for big stores).
- **Legacy Symfony 2.8 app and other raw SQL** write `AccountCash` without the listener; run
  `--reconcile --execute` on a schedule (cron) to catch them.
- **Dates out of entry order:** some rows are entered after later-dated ones (store 154,
  mobile 37: one sale of 1,066 dated 31-10-2026 23:30, entered after 1 November sales; most
  likely an offline sale synced late). The one-account view therefore runs in entry order from
  the first to the last row dated in the period, marks such rows Backdated / Post-dated, and
  takes its four figures from those rows; the all-accounts summary counts by date (as Cash
  Overview does). Separate issue: the UTC / UTC+6 mix from the Medicine plan.
- Store 154 has no default Cash account ticked; mobile account 30 (333) belongs to another
  store.

## Live without the console

`docs/plans/account-cash-flow.sql`: the migration's tables, a per-store preview,
backfill and check in plain SQL (MySQL 8). Tested locally on store 119: rows and
balance rows identical to `app:accounting:cash-flow --store=119 --execute`, check
clean, a second run writes nothing.


## Cash Overview reads the ledger

`/accounting/transaction/cash-overview` (and its PDF) now reads `account_cash_flow`
through `AccountCashFlowRepository::cashOverview()`, in the array shapes the old
AccountCash methods returned, so both templates are unchanged apart from showing
negative closings. Stores without a built ledger (`hasLedger()` false) keep the
AccountCash queries. Dates: the entry's transaction date (AccountCash.created),
where the old page used `updated`. Bank and mobile tables gain Unassigned rows,
so each adds up to its method's total. Store 154 on 05-12-2026 matches the old
page: 854,715 / 303,375 / 368,130 / 1,526,220.

## Columns: debit / credit

`account_cash_flow.receive` and `.payment` were renamed to `debit` (money in) and
`credit` (money out), the same names as AccountCash. Entity getters `getDebit()` /
`getCredit()`; repository arrays use `debit` / `credit` keys. Pages still label
them Receive / Payment. The migration and `account-cash-flow.sql` create the new
names directly.
