<?php

namespace App\Accounting\Entity;

use App\Tool\Entity\GlobalOption;
use Doctrine\ORM\Mapping as ORM;

/**
 * AccountCashFlowBalance
 *
 * One row per AccountCashFlow ledger (store + ledgerKey): its current closing
 * amount and last ledger row. The writer locks this row (SELECT ... FOR UPDATE
 * on the unique key, a single record lock) before appending to the ledger, so
 * concurrent transactions on one account queue up instead of reading the same
 * opening amount. It also gives current balances without summing the ledger.
 *
 * Written only by AccountCashFlowRepository.
 */
#[ORM\Table(name: 'account_cash_flow_balance')]
#[ORM\UniqueConstraint(name: 'UNIQ_ACFB_LEDGER', columns: ['globalOption_id', 'ledgerKey'])]
#[ORM\Entity]
class AccountCashFlowBalance
{
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[ORM\ManyToOne(targetEntity: GlobalOption::class)]
    private $globalOption;

    #[ORM\Column(name: 'ledgerKey', type: 'string', length: 30)]
    private $ledgerKey;

    /** Closing amount of the last ledger row */
    #[ORM\Column(name: 'closingAmount', type: 'decimal', precision: 16, scale: 2)]
    private $closingAmount = 0;

    /** account_cash_flow.id of the last row; NULL until the first row is written */
    #[ORM\Column(name: 'lastFlowId', type: 'integer', nullable: true)]
    private $lastFlowId;

    #[ORM\Column(name: 'updated', type: 'datetime', nullable: true)]
    private $updated;

    public function getId() { return $this->id; }
    public function getGlobalOption() { return $this->globalOption; }
    public function getLedgerKey() { return $this->ledgerKey; }
    public function getClosingAmount() { return $this->closingAmount; }
    public function getLastFlowId() { return $this->lastFlowId; }
    public function getUpdated() { return $this->updated; }
}
