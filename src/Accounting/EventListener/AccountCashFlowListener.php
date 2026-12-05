<?php

namespace App\Accounting\EventListener;

use App\Accounting\Entity\AccountBalanceTransfer;
use App\Accounting\Entity\AccountCash;
use App\Accounting\Entity\AccountCashFlow;
use App\Accounting\Entity\AccountConditionLedger;
use App\Accounting\Entity\AccountJournal;
use App\Accounting\Entity\AccountLoan;
use App\Accounting\Entity\AccountPurchase;
use App\Accounting\Entity\AccountPurchaseReturn;
use App\Accounting\Entity\AccountSales;
use App\Accounting\Entity\AccountSalesAdjustment;
use App\Accounting\Entity\AccountSalesReturn;
use App\Accounting\Entity\Expenditure;
use App\Accounting\Entity\PaymentSalary;
use App\Accounting\Entity\PettyCash;
use App\Accounting\Repository\AccountCashFlowRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostRemoveEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;

/**
 * Keeps the AccountCashFlow ledger in step with AccountCash, inside the same
 * database transaction as the flush that changed AccountCash
 * (docs/plans/account-cash-flow.md, step 2).
 *
 * - postPersist / postUpdate of an AccountCash row: sync it (entry or adjust).
 *   Doctrine runs these after its INSERT/UPDATE and before COMMIT.
 * - Deleting an AccountCash row, or a document whose AccountCash rows the
 *   database deletes by cascade (sales, purchase, expense, ...): the ids are
 *   read in onFlush, while they still exist, and reversed in postRemove.
 *
 * Bulk DQL deletes and raw SQL never reach this listener: those callers use
 * AccountCashFlowRepository::deleteCash() / syncSources(), and anything left
 * over is found by app:accounting:cash-flow --reconcile.
 */
final class AccountCashFlowListener
{
    /** document class => AccountCash column that cascades from it */
    private const CASCADES = [
        AccountSales::class => 'accountSales_id',
        AccountPurchase::class => 'accountPurchase_id',
        AccountSalesReturn::class => 'accountSalesReturn_id',
        AccountPurchaseReturn::class => 'accountPurchaseReturn_id',
        Expenditure::class => 'expenditure_id',
        AccountJournal::class => 'accountJournal_id',
        AccountBalanceTransfer::class => 'balanceTransfer_id',
        AccountLoan::class => 'accountLoan_id',
        PaymentSalary::class => 'paymentSalary_id',
        PettyCash::class => 'pettyCash_id',
        AccountSalesAdjustment::class => 'accountSalesAdjustment_id',
        AccountConditionLedger::class => 'conditionLedger_id',
    ];

    /** @var array<int, AccountCash> AccountCash rows inserted or updated by the current flush */
    private array $inFlight = [];

    /** @var array<int, int[]> removed object id => AccountCash ids it takes with it */
    private array $removed = [];

    public function onFlush(OnFlushEventArgs $args): void
    {
        $em = $args->getObjectManager();
        $uow = $em->getUnitOfWork();
        // a flush that failed never reached postFlush: start clean
        $this->inFlight = [];
        $this->removed = [];

        foreach ([...$uow->getScheduledEntityInsertions(), ...$uow->getScheduledEntityUpdates()] as $entity) {
            if ($entity instanceof AccountCash) {
                $this->inFlight[spl_object_id($entity)] = $entity;
            }
        }

        foreach ($uow->getScheduledEntityDeletions() as $entity) {
            if ($entity instanceof AccountCash) {
                if (null !== $entity->getId()) {
                    $this->removed[spl_object_id($entity)] = [(int) $entity->getId()];
                }
                continue;
            }
            foreach (self::CASCADES as $class => $column) {
                if ($entity instanceof $class && null !== $entity->getId()) {
                    $ids = $em->getConnection()->fetchFirstColumn(
                        "SELECT id FROM AccountCash WHERE {$column} = :id",
                        ['id' => $entity->getId()]
                    );
                    if ($ids) {
                        $this->removed[spl_object_id($entity)] = array_map('intval', $ids);
                    }
                    break;
                }
            }
        }
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        if ($args->getObject() instanceof AccountCash) {
            $this->sync($args->getObjectManager(), [(int) $args->getObject()->getId()]);
        }
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        if ($args->getObject() instanceof AccountCash) {
            $this->sync($args->getObjectManager(), [(int) $args->getObject()->getId()]);
        }
    }

    public function postRemove(PostRemoveEventArgs $args): void
    {
        $oid = spl_object_id($args->getObject());
        if (isset($this->removed[$oid])) {
            $ids = $this->removed[$oid];
            unset($this->removed[$oid]);
            $this->sync($args->getObjectManager(), $ids);
        }
    }

    public function postFlush(PostFlushEventArgs $args): void
    {
        $this->inFlight = [];
        $this->removed = [];
    }

    private function sync(EntityManagerInterface $em, array $ids): void
    {
        // rows still waiting for their own event in this flush stay out of a replay
        $pending = [];
        foreach ($this->inFlight as $cash) {
            if (null !== $cash->getId()) {
                $pending[] = (int) $cash->getId();
            }
        }

        /** @var AccountCashFlowRepository $flow */
        $flow = $em->getRepository(AccountCashFlow::class);
        $flow->syncSources($ids, $pending);
    }
}
