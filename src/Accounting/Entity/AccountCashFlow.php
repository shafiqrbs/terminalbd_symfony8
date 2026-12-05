<?php

namespace App\Accounting\Entity;

use App\Accounting\Repository\AccountCashFlowRepository;
use App\Tool\Entity\GlobalOption;
use App\Tool\Entity\TransactionMethod;
use App\User\Entity\User;
use Doctrine\ORM\Mapping as ORM;

/**
 * AccountCashFlow
 *
 * Account-wise cash ledger: one row per money movement of one account, with
 * opening and closing amounts kept in sequence. The source is always an
 * AccountCash row (accountCashId). See docs/plans/account-cash-flow*.md.
 *
 * A ledger is identified by (globalOption, ledgerKey):
 *   "1"          Cash (sub-account: the store's default Cash account, if any)
 *   "2:<id>"     Bank account <id>          "2:0" bank, no account (Unassigned)
 *   "3:m<id>"    Mobile account <id>        "3:b<id>" mobile, held in account_bank
 *   "3:0"        mobile, no account (Unassigned)
 *   "<method>"   any other method, "0" no method
 *
 * Rows are written only by AccountCashFlowRepository (DBAL, inside the
 * AccountCash transaction) and never updated or deleted: a change to the
 * source adds an "adjust" row, a deleted source a "reversal" row.
 *
 * accountCashId is a plain column, not a foreign key, so it still names the
 * source after the AccountCash row is deleted (needed to reverse it).
 * Associations are one-way: no inverse side is added to the linked entities.
 */
#[ORM\Table(name: 'account_cash_flow')]
#[ORM\Index(name: 'IDX_ACF_LEDGER', columns: ['globalOption_id', 'ledgerKey', 'id'])]
#[ORM\Index(name: 'IDX_ACF_LEDGER_DATE', columns: ['globalOption_id', 'ledgerKey', 'transactionDate'])]
#[ORM\Index(name: 'IDX_ACF_SOURCE', columns: ['accountCashId'])]
#[ORM\Index(name: 'IDX_ACF_STORE_DATE', columns: ['globalOption_id', 'transactionDate'])]
#[ORM\Entity(repositoryClass: AccountCashFlowRepository::class)]
class AccountCashFlow
{
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[ORM\ManyToOne(targetEntity: GlobalOption::class)]
    private $globalOption;

    /** Ledger identity within the store, see the class comment */
    #[ORM\Column(name: 'ledgerKey', type: 'string', length: 30)]
    private $ledgerKey;

    /** Account */
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[ORM\ManyToOne(targetEntity: TransactionMethod::class)]
    private $transactionMethod;

    /** Sub-account: bank account, the default Cash account, or a mobile wallet kept in account_bank */
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[ORM\ManyToOne(targetEntity: AccountBank::class)]
    private $accountBank;

    /** Sub-account: mobile banking account */
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[ORM\ManyToOne(targetEntity: AccountMobileBank::class)]
    private $accountMobileBank;

    /** Source AccountCash.id (no foreign key, see the class comment); NULL for opening/reconcile rows */
    #[ORM\Column(name: 'accountCashId', type: 'integer', nullable: true)]
    private $accountCashId;

    /** AccountCash.processHead as written by the source */
    #[ORM\Column(name: 'processHead', type: 'string', length: 50, nullable: true)]
    private $processHead;

    /** Normalised type: Sales, Purchase, SalesReturn, Expense, PurchaseReturn, BalanceTransfer, Journal, ... */
    #[ORM\Column(name: 'transactionType', type: 'string', length: 50, nullable: true)]
    private $transactionType;

    /** entry, adjust, reversal, opening or reconcile */
    #[ORM\Column(name: 'entryType', type: 'string', length: 20)]
    private $entryType;

    #[ORM\Column(name: 'openingAmount', type: 'decimal', precision: 16, scale: 2)]
    private $openingAmount = 0;

    /** Money in (AccountCash.debit) */
    #[ORM\Column(name: 'debit', type: 'decimal', precision: 16, scale: 2)]
    private $debit = 0;

    /** Money out (AccountCash.credit) */
    #[ORM\Column(name: 'credit', type: 'decimal', precision: 16, scale: 2)]
    private $credit = 0;

    #[ORM\Column(name: 'closingAmount', type: 'decimal', precision: 16, scale: 2)]
    private $closingAmount = 0;

    /** Contra account kind: customer, vendor, expense, account or head */
    #[ORM\Column(name: 'contraType', type: 'string', length: 20, nullable: true)]
    private $contraType;

    /** Id of the contra record in its own table (Customer, vendor, expenseCategory, account_bank, ...) */
    #[ORM\Column(name: 'contraId', type: 'integer', nullable: true)]
    private $contraId;

    /** Contra account name at the time of writing */
    #[ORM\Column(name: 'contraName', type: 'string', length: 255, nullable: true)]
    private $contraName;

    #[ORM\Column(name: 'accountRefNo', type: 'string', length: 50, nullable: true)]
    private $accountRefNo;

    /** Business date of the movement: AccountCash.created */
    #[ORM\Column(name: 'transactionDate', type: 'datetime', nullable: true)]
    private $transactionDate;

    /** When this ledger row was written */
    #[ORM\Column(name: 'created', type: 'datetime')]
    private $created;

    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[ORM\ManyToOne(targetEntity: User::class)]
    private $createdBy;

    public function getId() { return $this->id; }
    public function getGlobalOption() { return $this->globalOption; }
    public function getLedgerKey() { return $this->ledgerKey; }
    public function getTransactionMethod() { return $this->transactionMethod; }
    public function getAccountBank() { return $this->accountBank; }
    public function getAccountMobileBank() { return $this->accountMobileBank; }
    public function getAccountCashId() { return $this->accountCashId; }
    public function getProcessHead() { return $this->processHead; }
    public function getTransactionType() { return $this->transactionType; }
    public function getEntryType() { return $this->entryType; }
    public function getOpeningAmount() { return $this->openingAmount; }
    public function getDebit() { return $this->debit; }
    public function getCredit() { return $this->credit; }
    public function getClosingAmount() { return $this->closingAmount; }
    public function getContraType() { return $this->contraType; }
    public function getContraId() { return $this->contraId; }
    public function getContraName() { return $this->contraName; }
    public function getAccountRefNo() { return $this->accountRefNo; }
    public function getTransactionDate() { return $this->transactionDate; }
    public function getCreated() { return $this->created; }
    public function getCreatedBy() { return $this->createdBy; }
}
