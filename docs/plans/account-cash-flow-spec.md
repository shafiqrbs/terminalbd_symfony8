# AccountCashFlow: owner's specification

Received 2026-12-05 in English and Bangla (the Bangla version says the same thing). Kept as
given; the plan is in `account-cash-flow.md`.

## 1. Create new entity: AccountCashFlow

- Create a new entity named `AccountCashFlow`.
- It manages and maintains financial transactions and ledger records for different accounts.

## 2. Account-wise ledger management

- Create a separate ledger for each account.
- Keep all financial transactions under their account's ledger.
- Identify the Account and Sub-Account from `transactionMethod_id`.
- Each ledger must keep a continuous record of all financial movements.

## 3. Opening amount and closing amount

Each ledger entry keeps an Opening Amount and a Closing Amount.

- **Opening Amount:** the Closing Amount of the previous ledger entry.
- **Closing Amount:** the Opening Amount adjusted by this transaction's Receive or Payment.

## 4. Transactions to implement

1. Purchase
2. Sales
3. Sales Return
4. Expense

- Generate ledger entries from each transaction's financial impact.
- Record each transaction under the correct Account and Sub-Account.
- Only approved financial transactions generate ledger entries.

## 5. Financial transactions and sub-accounts

- Only financial transactions are recorded in `AccountCashFlow`.
- Each transaction is tied to its account through `transactionMethod_id`.
- If there is a Sub-Account, the entry is also linked to it.
- Non-financial transactions generate no cash-flow entry.
- Record transactions against the correct account and transaction method.

## 6. Receive, payment and closing balance

Every financial transaction is either a Receive or a Payment.

- **Receive** increases the account balance; **Payment** decreases it.
- The Opening Amount of a new entry is the Closing Amount of the previous entry for the same
  Account and Sub-Account.

Formula:

- Receive: `Closing = Opening + Receive amount`
- Payment: `Closing = Opening - Payment amount`

## 7. Expected outcome

A complete ledger for each Account and Sub-Account, giving:

- account-wise ledger;
- sub-account-wise ledger;
- opening balance;
- total receive;
- total payment;
- closing balance;
- transaction-method-wise financial summary.

## 8. Business rules

1. Every approved financial transaction generates its `AccountCashFlow` entry.
2. Each entry is linked to the correct Account, Sub-Account and Transaction Method.
3. Opening and Closing Amounts are kept in sequence.
4. No duplicate ledger entries for the same transaction.
5. Account balances stay consistent with the ledger.
6. Use database transactions and locking so concurrent transactions can't corrupt balances.

**Final requirement:** `AccountCashFlow` is a central financial ledger that tracks all
account-wise and sub-account-wise money movements, with accurate Receive, Payment, Opening
Balance and Closing Balance.
