<?php

namespace App\Accounting\Command;

use App\Accounting\Entity\AccountCashFlow;
use App\Accounting\Repository\AccountCashFlowRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * AccountCashFlow ledger maintenance (docs/plans/account-cash-flow.md).
 * Dry run unless --execute is given.
 *
 *   bin/console app:accounting:cash-flow --store=154                       # what would be done
 *   bin/console app:accounting:cash-flow --store=154 --execute             # backfill missing ledgers
 *   bin/console app:accounting:cash-flow --store=154 --reconcile --execute # fix rows changed outside Doctrine
 *   bin/console app:accounting:cash-flow --store=154 --check               # closing = AccountCash, per ledger
 *   bin/console app:accounting:cash-flow --all --execute                   # every store
 *
 * Backfill replays the whole AccountCash history of each ledger that has no
 * rows yet; ledgers that already have rows are never rewritten.
 */
#[AsCommand(
    name: 'app:accounting:cash-flow',
    description: 'Backfill, reconcile or check the AccountCashFlow ledger from AccountCash. Dry run unless --execute.',
)]
final class CashFlowCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('store', null, InputOption::VALUE_REQUIRED, 'GlobalOption id (store)')
            ->addOption('all', null, InputOption::VALUE_NONE, 'Every store that has AccountCash rows')
            ->addOption('reconcile', null, InputOption::VALUE_NONE, 'Write adjust/reversal rows for AccountCash rows changed or deleted outside Doctrine')
            ->addOption('check', null, InputOption::VALUE_NONE, 'Only compare each ledger closing with AccountCash (read only)')
            ->addOption('execute', null, InputOption::VALUE_NONE, 'Write (default: dry run)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $write = (bool) $input->getOption('execute');
        $store = $input->getOption('store');
        $all = (bool) $input->getOption('all');

        if (1 !== (null !== $store) + $all) {
            $io->error('Give exactly one of --store=ID or --all.');

            return Command::INVALID;
        }

        /** @var AccountCashFlowRepository $flow */
        $flow = $this->em->getRepository(AccountCashFlow::class);
        $stores = $all
            ? array_map('intval', $this->em->getConnection()->fetchFirstColumn('SELECT DISTINCT globalOption_id FROM AccountCash WHERE globalOption_id IS NOT NULL ORDER BY globalOption_id'))
            : [(int) $store];

        $failed = 0;
        foreach ($stores as $id) {
            if ($input->getOption('check')) {
                $failed += $this->check($io, $flow, $id);
            } elseif ($input->getOption('reconcile')) {
                $this->reconcile($io, $flow, $id, $write);
            } else {
                $this->backfill($io, $flow, $id, $write);
            }
        }
        if (!$write && !$input->getOption('check')) {
            $io->note('Dry run: nothing was written. Add --execute to write.');
        }

        return $failed ? Command::FAILURE : Command::SUCCESS;
    }

    private function backfill(SymfonyStyle $io, AccountCashFlowRepository $flow, int $store, bool $write): void
    {
        $heads = $flow->ledgerHeads($store);
        $todo = array_filter($flow->sourceLedgers($store), fn ($l) => null === ($heads[$l['ledgerKey']]['lastFlowId'] ?? null));
        if (!$todo) {
            $io->writeln("Store {$store}: every ledger already has rows.");

            return;
        }
        $io->writeln(sprintf('Store %d: %d ledger(s) to backfill, %s AccountCash rows.', $store, count($todo), number_format(array_sum(array_column($todo, 'n')))));
        if ($io->isVerbose()) {
            $io->table(['Ledger', 'AccountCash rows', 'Net'], array_map(fn ($l) => [$l['ledgerKey'], $l['n'], $l['net']], $todo));
        }
        if ($write) {
            $t = microtime(true);
            $done = $flow->backfillStore($store);
            $io->writeln(sprintf('  wrote %s rows in %d ledger(s), %.1fs', number_format($done['rows']), $done['ledgers'], microtime(true) - $t));
        }
    }

    private function reconcile(SymfonyStyle $io, AccountCashFlowRepository $flow, int $store, bool $write): void
    {
        $ids = $flow->driftedSources($store);
        $io->writeln(sprintf('Store %d: %d AccountCash row(s) differ from the ledger.', $store, count($ids)));
        if ($io->isVerbose() && $ids) {
            $io->writeln('  ids: '.implode(', ', array_slice($ids, 0, 50)).(count($ids) > 50 ? ', ...' : ''));
        }
        if ($write && $ids) {
            $rows = 0;
            foreach (array_chunk($ids, 500) as $chunk) {
                $rows += $this->em->getConnection()->transactional(fn () => $flow->syncSources($chunk));
            }
            $io->writeln("  wrote {$rows} row(s)");
        }
    }

    private function check(SymfonyStyle $io, AccountCashFlowRepository $flow, int $store): int
    {
        $rows = $flow->checkStore($store);
        $bad = array_filter($rows, fn ($r) => !$r['ok']);
        $io->writeln(sprintf('Store %d: %d ledger(s), %d out of step.', $store, count($rows), count($bad)));
        if ($bad || $io->isVerbose()) {
            $io->table(['Ledger', 'Balance row', 'Last row', 'Ledger sum', 'AccountCash', 'OK'], array_map(
                fn ($r) => [$r['ledgerKey'], $r['head'], $r['lastRow'] ?? '-', $r['ledgerSum'] ?? '-', $r['accountCash'], $r['ok'] ? 'yes' : 'NO'],
                $io->isVerbose() ? $rows : $bad
            ));
        }

        return count($bad);
    }
}
