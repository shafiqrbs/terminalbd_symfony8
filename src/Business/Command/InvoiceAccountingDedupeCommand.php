<?php

namespace App\Business\Command;

use App\Accounting\Entity\AccountCashFlow;
use App\Accounting\Repository\AccountCashFlowRepository;
use Doctrine\DBAL\Connection;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Removes the extra "Sales" accounting rows of Business invoices.
 *
 * Approving an invoice (Done/Delivered) writes one account_sales row through
 * AccountSalesRepository::insertBusinessAccountInvoice(); Reverse deletes it.
 * Some invoices were approved again without a reverse - mostly because the
 * edit URL reopened finished invoices (fixed in 3102cb6b2), or a double
 * submit - so they carry 2-4 rows and the sale counts 2-4 times in the
 * customer's balance and, where money was received, in cash.
 *
 * Per invoice it keeps one row: the one whose total equals the invoice's
 * current total (total, or total - tloPrice), preferring the one whose
 * received amount also equals the invoice's, then the oldest. Invoices where
 * no row matches are listed and left alone, and so are invoices of customers
 * whose balance would end below zero (the duplicate was most likely settled
 * by hand with a payment or credit; --include-credit cleans them too). For
 * every other row it
 *  - deletes its AccountCash rows through the cash flow ledger (a reversal
 *    row is written, as for any deleted cash);
 *  - lowers the stored running `balance` of the customer's later
 *    account_sales rows by the row's (total - received), which that balance
 *    included when it was written;
 *  - deletes the account_sales row.
 *
 * Dry run unless --execute: the dry run does exactly the same work inside a
 * transaction and rolls it back, so the before/after figures it prints are
 * real.
 *
 *   bin/console app:business:invoice-accounting-dedupe --all --report=/tmp/dedupe.csv
 *   bin/console app:business:invoice-accounting-dedupe --store=154
 *   bin/console app:business:invoice-accounting-dedupe --all --execute
 */
#[AsCommand(
    name: 'app:business:invoice-accounting-dedupe',
    description: 'Remove extra Sales accounting rows of Business invoices approved more than once. Dry run unless --execute.',
)]
final class InvoiceAccountingDedupeCommand extends Command
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('store', null, InputOption::VALUE_REQUIRED, 'GlobalOption id (store)')
            ->addOption('all', null, InputOption::VALUE_NONE, 'Every store')
            ->addOption('include-credit', null, InputOption::VALUE_NONE, 'Also clean customers whose balance would end below zero (default: leave them for a manual check)')
            ->addOption('report', null, InputOption::VALUE_REQUIRED, 'Write the plan, one line per accounting row, to this CSV file')
            ->addOption('execute', null, InputOption::VALUE_NONE, 'Commit the changes (default: dry run, rolled back)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $write = (bool) $input->getOption('execute');
        $store = $input->getOption('store');
        if (1 !== (null !== $store) + (bool) $input->getOption('all')) {
            $io->error('Give exactly one of --store=ID or --all.');

            return Command::INVALID;
        }
        $conn = $this->em->getConnection();

        $plan = $this->plan($conn, null === $store ? null : (int) $store);
        if (!$plan['invoices']) {
            $io->success('No Business invoice has more than one Sales accounting row.');

            return Command::SUCCESS;
        }
        // A customer whose balance would end below zero has most likely had the
        // duplicate settled by hand already (a payment or credit entered
        // against it): removing it would show money they never paid in
        // advance. Those customers' invoices are left for a person to check.
        $invoices = $plan['invoices'];
        foreach ($invoices as &$inv) {
            $inv['reason'] = null === $inv['keep'] ? 'no row matches the invoice' : null;
        }
        unset($inv);
        if (!$input->getOption('include-credit')) {
            $delta = [];
            foreach ($invoices as $inv) {
                foreach ($inv['reason'] ? [] : $inv['rows'] as $row) {
                    if ($row['id'] !== $inv['keep'] && $row['customer_id']) {
                        $delta[$row['customer_id']] = ($delta[$row['customer_id']] ?? 0) + (float) $row['totalAmount'] - (float) $row['amount'];
                    }
                }
            }
            $now = $delta ? $conn->fetchAllKeyValue(
                "SELECT customer_id, SUM(totalAmount) - SUM(amount) FROM account_sales WHERE process = 'approved' AND customer_id IN (?) GROUP BY customer_id",
                [array_keys($delta)], [\Doctrine\DBAL\ArrayParameterType::INTEGER]
            ) : [];
            foreach ($invoices as &$inv) {
                foreach ($inv['reason'] ? [] : $inv['rows'] as $row) {
                    $c = $row['customer_id'];
                    if ($row['id'] !== $inv['keep'] && $c && isset($delta[$c]) && (float) ($now[$c] ?? 0) - $delta[$c] < -0.5) {
                        $inv['reason'] = sprintf('customer %d would end with a credit of %s', $c, number_format($delta[$c] - (float) ($now[$c] ?? 0), 2));
                        break;
                    }
                }
            }
            unset($inv);
        }
        $plan['invoices'] = $invoices;
        if ($file = $input->getOption('report')) {
            $this->writeReport($file, $invoices);
            $io->text("Plan written to $file");
        }

        $delete = [];
        $skipped = [];
        foreach ($invoices as $inv) {
            if ($inv['reason']) {
                $skipped[] = $inv;
                continue;
            }
            foreach ($inv['rows'] as $row) {
                if ($row['id'] !== $inv['keep']) {
                    $delete[] = $row;
                }
            }
        }
        $customers = array_values(array_unique(array_filter(array_column($delete, 'customer_id'))));
        $stores = array_values(array_unique(array_column($delete, 'globalOption_id')));

        $before = $this->snapshot($conn, $customers, $stores, array_column($delete, 'id'));

        /** @var AccountCashFlowRepository $flow */
        $flow = $this->em->getRepository(AccountCashFlow::class);
        $conn->beginTransaction();
        try {
            foreach ($delete as $row) {
                $flow->deleteQuery('DELETE App\Accounting\Entity\AccountCash e WHERE e.accountSales = '.(int) $row['id'])->execute();
                if ($row['customer_id']) {
                    $conn->executeStatement(
                        "UPDATE account_sales SET balance = balance - :delta
                         WHERE globalOption_id = :store AND customer_id = :customer AND process = 'approved' AND id > :id",
                        ['delta' => (float) $row['totalAmount'] - (float) $row['amount'], 'store' => $row['globalOption_id'], 'customer' => $row['customer_id'], 'id' => $row['id']]
                    );
                }
                $conn->executeStatement('DELETE FROM account_sales WHERE id = :id', ['id' => $row['id']]);
            }
            $after = $this->snapshot($conn, $customers, $stores, array_column($delete, 'id'));
            $write ? $conn->commit() : $conn->rollBack();
        } catch (\Throwable $e) {
            $conn->rollBack();
            throw $e;
        }

        $this->summary($io, $plan, $delete, $skipped, $before, $after, $customers);
        $io->{$write ? 'success' : 'note'}($write
            ? sprintf('Done: %d accounting rows removed.', count($delete))
            : 'Dry run: the work above was done inside a transaction and rolled back. Nothing was changed. Add --execute to commit.');

        return Command::SUCCESS;
    }

    /**
     * @return array{invoices: list<array{id:int, invoice:string, store:int, config:int, total:float, received:float, tlo:float, keep:?int, rows:list<array>}>}
     */
    private function plan(Connection $conn, ?int $store): array
    {
        $scope = null === $store ? '' : ' AND globalOption_id = '.$store;
        $rows = $conn->fetchAllAssociative(
            "SELECT a.id, a.businessInvoice_id, a.globalOption_id, a.customer_id, a.totalAmount, a.amount, a.balance, a.created,
                    (SELECT COUNT(*) FROM AccountCash c WHERE c.accountSales_id = a.id) cash_rows,
                    (SELECT COALESCE(SUM(c.debit), 0) - COALESCE(SUM(c.credit), 0) FROM AccountCash c WHERE c.accountSales_id = a.id) cash_amount
             FROM account_sales a
             WHERE a.processType = 'Sales' AND a.businessInvoice_id IN (
                 SELECT businessInvoice_id FROM account_sales
                 WHERE processType = 'Sales' AND businessInvoice_id IS NOT NULL$scope
                 GROUP BY businessInvoice_id HAVING COUNT(*) > 1)
             ORDER BY a.businessInvoice_id, a.id"
        );
        $byInvoice = [];
        foreach ($rows as $r) {
            $byInvoice[(int) $r['businessInvoice_id']][] = $r;
        }
        if (!$byInvoice) {
            return ['invoices' => []];
        }
        $invoices = $conn->fetchAllAssociativeIndexed(
            'SELECT id, invoice, businessConfig_id, process, total, received, tloPrice FROM business_invoice WHERE id IN (?)',
            [array_keys($byInvoice)],
            [\Doctrine\DBAL\ArrayParameterType::INTEGER]
        );

        $out = [];
        foreach ($byInvoice as $id => $list) {
            $i = $invoices[$id];
            $total = round((float) $i['total'], 2);
            $tlo = round((float) $i['tloPrice'], 2);
            $received = round((float) $i['received'], 2);
            $best = null;
            $bestScore = 0;
            foreach ($list as $r) {
                $rt = round((float) $r['totalAmount'], 2);
                $score = ($rt === $total || $rt === round($total - $tlo, 2)) ? 2 : 0;
                if ($score && round((float) $r['amount'], 2) === $received) {
                    $score++;
                }
                if ($score > $bestScore) {
                    $best = (int) $r['id'];
                    $bestScore = $score;
                }
            }
            $out[] = [
                'id' => $id, 'invoice' => (string) $i['invoice'], 'store' => (int) $list[0]['globalOption_id'],
                'config' => (int) $i['businessConfig_id'], 'process' => $i['process'],
                'total' => $total, 'received' => $received, 'tlo' => $tlo,
                'keep' => $best, 'rows' => array_map(fn ($r) => array_merge($r, ['id' => (int) $r['id']]), $list),
            ];
        }

        return ['invoices' => $out];
    }

    /** Customer balances (computed and stored), store cash and cash-ledger closings. */
    private function snapshot(Connection $conn, array $customers, array $stores, array $deleteIds): array
    {
        $types = [\Doctrine\DBAL\ArrayParameterType::INTEGER];
        $cust = $customers ? $conn->fetchAllAssociativeIndexed(
            "SELECT customer_id,
                    ROUND(SUM(totalAmount) - SUM(amount), 2) computed,
                    ROUND((SELECT b.balance FROM account_sales b WHERE b.customer_id = s.customer_id AND b.globalOption_id = s.globalOption_id AND b.process = 'approved' ORDER BY b.id DESC LIMIT 1), 2) stored_balance
             FROM account_sales s WHERE process = 'approved' AND customer_id IN (?) GROUP BY customer_id, globalOption_id",
            [$customers], $types
        ) : [];
        $cash = $conn->fetchAllKeyValue(
            'SELECT globalOption_id, ROUND(SUM(debit) - SUM(credit), 2) FROM AccountCash WHERE globalOption_id IN (?) GROUP BY globalOption_id',
            [$stores], $types
        );
        $ledger = $conn->fetchAllKeyValue(
            'SELECT globalOption_id, ROUND(SUM(closingAmount), 2) FROM account_cash_flow_balance WHERE globalOption_id IN (?) GROUP BY globalOption_id',
            [$stores], $types
        );
        $left = (int) $conn->fetchOne('SELECT COUNT(*) FROM account_sales WHERE id IN (?)', [$deleteIds], $types);

        return ['customers' => $cust, 'cash' => $cash, 'ledger' => $ledger, 'rows_left' => $left];
    }

    private function summary(SymfonyStyle $io, array $plan, array $delete, array $skipped, array $before, array $after, array $customers): void
    {
        $io->section('Plan');
        $io->definitionList(
            ['Invoices with more than one Sales row' => count($plan['invoices'])],
            ['Accounting rows to remove' => count($delete)],
            ['Their cash rows' => array_sum(array_column($delete, 'cash_rows'))],
            ['Sales amount removed' => number_format(array_sum(array_column($delete, 'totalAmount')), 2)],
            ['Received amount removed' => number_format(array_sum(array_column($delete, 'amount')), 2)],
            ['Customers affected' => count($customers)],
            ['Invoices left alone for a manual check' => count($skipped)],
        );
        foreach ($skipped as $s) {
            $io->text(sprintf('  left alone: invoice %d (%s), store %d: %s', $s['id'], $s['invoice'], $s['store'], $s['reason']));
        }

        $io->section('Stores: cash (AccountCash debit - credit) and cash flow ledger closing');
        $rows = [];
        foreach (array_keys($before['cash']) as $s) {
            $rows[] = [$s, $before['cash'][$s], $after['cash'][$s] ?? 0, round(($after['cash'][$s] ?? 0) - $before['cash'][$s], 2),
                $before['ledger'][$s] ?? '-', $after['ledger'][$s] ?? '-', isset($before['ledger'][$s]) ? round(($after['ledger'][$s] ?? 0) - $before['ledger'][$s], 2) : '-'];
        }
        $io->table(['Store', 'Cash before', 'Cash after', 'Change', 'Ledger before', 'Ledger after', 'Change'], $rows);

        $io->section('Customers with the largest change (balance = sales - received)');
        $rows = [];
        foreach ($before['customers'] as $id => $b) {
            $a = $after['customers'][$id] ?? ['computed' => 0, 'stored_balance' => 0];
            $rows[] = [$id, $b['computed'], $a['computed'], round($a['computed'] - $b['computed'], 2), $b['stored_balance'], $a['stored_balance'],
                round((float) $a['computed'], 2) === round((float) $a['stored_balance'], 2) ? 'yes' : 'no'];
        }
        usort($rows, fn ($x, $y) => abs($y[3]) <=> abs($x[3]));
        $io->table(['Customer', 'Balance before', 'After', 'Change', 'Stored before', 'Stored after', 'Stored = computed after'], array_slice($rows, 0, 15));
        $io->text(sprintf('%d customers in all; full list with --report.', count($rows)));
        $io->text(sprintf('Rows still present after the run (inside the transaction): %d (expected 0).', $after['rows_left']));
    }

    private function writeReport(string $file, array $invoices): void
    {
        $fh = fopen($file, 'w');
        fputcsv($fh, ['store', 'business_config', 'invoice_id', 'invoice_no', 'process', 'invoice_total', 'invoice_received',
            'account_sales_id', 'row_date', 'row_total', 'row_received', 'customer_id', 'cash_rows', 'cash_amount', 'action']);
        foreach ($invoices as $inv) {
            foreach ($inv['rows'] as $r) {
                fputcsv($fh, [$inv['store'], $inv['config'], $inv['id'], $inv['invoice'], $inv['process'], $inv['total'], $inv['received'],
                    $r['id'], $r['created'], round((float) $r['totalAmount'], 2), round((float) $r['amount'], 2), $r['customer_id'],
                    $r['cash_rows'], round((float) $r['cash_amount'], 2),
                    $inv['reason'] ? 'left alone: '.$inv['reason'] : ($r['id'] === $inv['keep'] ? 'keep' : 'remove')]);
            }
        }
        fclose($fh);
    }
}
