<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Medicine dashboard speed: date indexes for the "today / this month"
 * queries, which only had a store index and read every row of the store
 * (medicine_sales: 675k rows for one store, ~1.7 s per query).
 *
 * Additive only: four new indexes, built online (INPLACE, LOCK=NONE).
 */
final class Version20261205180000 extends AbstractMigration
{
    private const INDEXES = [
        ['medicine_sales', 'IDX_MS_CONFIG_PROCESS_CREATED', 'medicineConfig_id, process, created'],
        ['account_purchase', 'IDX_AP_OPTION_PROCESS_CREATED', 'globalOption_id, process, created'],
        ['Expenditure', 'IDX_EXP_OPTION_PROCESS_UPDATED', 'globalOption_id, process, updated'],
        ['medicine_stock', 'IDX_MST_CONFIG_MIN', 'medicineConfig_id, minQuantity'],
    ];

    public function getDescription(): string
    {
        return 'Add date indexes for the Medicine dashboard queries';
    }

    public function up(Schema $schema): void
    {
        foreach (self::INDEXES as [$table, $name, $columns]) {
            if ($schema->getTable($table)->hasIndex($name)) {
                continue;
            }
            $this->addSql(sprintf('ALTER TABLE %s ADD INDEX %s (%s), ALGORITHM=INPLACE, LOCK=NONE', $table, $name, $columns));
        }
    }

    public function down(Schema $schema): void
    {
        foreach (self::INDEXES as [$table, $name]) {
            $this->addSql(sprintf('ALTER TABLE %s DROP INDEX %s', $table, $name));
        }
    }
}
