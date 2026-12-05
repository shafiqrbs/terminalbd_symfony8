<?php

namespace App\Medicine\Command;

use App\Medicine\Entity\MedicineStockHistory;
use App\Medicine\Repository\MedicineStockHistoryRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Step 3 of docs/plans/medicine-stock-history.md: fill medicine_stock_history
 * for medicines that have no ledger rows yet, from their opening quantity and
 * past stock lines. Dry run unless --execute is given.
 *
 *   bin/console app:medicine:stock-history:backfill --config=91            # dry run, one tenant
 *   bin/console app:medicine:stock-history:backfill --stock=1160469 -v      # one medicine, per-medicine lines
 *   bin/console app:medicine:stock-history:backfill --config=91 --execute   # write
 */
#[AsCommand(
    name: 'app:medicine:stock-history:backfill',
    description: 'Fill the Medicine stock ledger (medicine_stock_history) from past stock lines. Dry run unless --execute.',
)]
final class StockHistoryBackfillCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('config', null, InputOption::VALUE_REQUIRED, 'MedicineConfig id (tenant) to backfill')
            ->addOption('stock', null, InputOption::VALUE_REQUIRED, 'Backfill a single medicine_stock id')
            ->addOption('all', null, InputOption::VALUE_NONE, 'Every tenant (with --execute this writes for all of them)')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Stop after this many medicines')
            ->addOption('execute', null, InputOption::VALUE_NONE, 'Write the rows (default: dry run)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $write = (bool) $input->getOption('execute');
        $config = $input->getOption('config');
        $stock = $input->getOption('stock');
        $all = (bool) $input->getOption('all');
        $limit = $input->getOption('limit');

        if (1 !== (null !== $config) + (null !== $stock) + $all) {
            $io->error('Give exactly one of --config=ID, --stock=ID or --all.');

            return Command::INVALID;
        }

        $conn = $this->em->getConnection();
        $sql = 'SELECT id FROM medicine_stock';
        $params = [];
        if (null !== $stock) {
            $sql .= ' WHERE id = ?';
            $params[] = (int) $stock;
        } elseif (null !== $config) {
            $sql .= ' WHERE medicineConfig_id = ?';
            $params[] = (int) $config;
        }
        $sql .= ' ORDER BY id';
        if (null !== $limit) {
            $sql .= ' LIMIT ' . max(1, (int) $limit);
        }
        $ids = $conn->fetchFirstColumn($sql, $params);

        $io->title(sprintf('Medicine stock ledger backfill — %s, %d medicine(s)', $write ? 'WRITING' : 'dry run', count($ids)));
        if (!$ids) {
            $io->warning('No medicine found.');

            return Command::SUCCESS;
        }

        /** @var MedicineStockHistoryRepository $history */
        $history = $this->em->getRepository(MedicineStockHistory::class);
        $totals = ['written' => 0, 'dry-run' => 0, 'skipped' => 0, 'empty' => 0, 'missing' => 0];
        $rows = $events = $withGap = 0;
        $gapSum = 0.0;
        $largest = [];

        $progress = $output->isVerbose() ? null : $io->createProgressBar(count($ids));
        foreach ($ids as $id) {
            $r = $history->backfillStock((int) $id, $write);
            ++$totals[$r['status']];
            $rows += $r['rows'];
            $events += $r['events'];
            if (0.0 !== $r['gap']) {
                ++$withGap;
                $gapSum += abs($r['gap']);
                $largest[$id] = $r['gap'];
            }
            if ($output->isVerbose()) {
                $io->writeln(sprintf('  #%d  %-8s rows %5d  events %5d  reconcile %s  closing %s', $id, $r['status'], $r['rows'], $r['events'], $r['gap'], $r['closing']));
            } else {
                $progress->advance();
            }
            $this->em->clear();
        }
        $progress?->finish();
        $io->newLine(2);

        uasort($largest, static fn (float $a, float $b): int => abs($b) <=> abs($a));
        $io->table(['', 'count'], [
            [$write ? 'medicines written' : 'medicines that would be written', $totals[$write ? 'written' : 'dry-run']],
            ['skipped (already have ledger rows)', $totals['skipped']],
            ['empty (no opening, no lines, no stock)', $totals['empty']],
            ['ledger rows' . ($write ? '' : ' (would be)'), $rows],
            ['source lines replayed', $events],
            ['medicines needing a reconcile row', $withGap],
            ['total |reconcile| quantity', round($gapSum, 4)],
        ]);
        if ($largest) {
            $io->writeln('Largest reconcile differences (stock id => quantity): ' . json_encode(array_slice($largest, 0, 10, true)));
        }
        $write ? $io->success('Backfill written.') : $io->note('Dry run: nothing was written. Add --execute to write.');

        return Command::SUCCESS;
    }
}
