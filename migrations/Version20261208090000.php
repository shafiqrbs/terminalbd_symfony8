<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Hospital module speed pass: three date indexes.
 *
 * - hms_invoice_transaction (updated) and (created): the sales summary, the
 *   hospital dashboard and the sales details report filter payments by date,
 *   but the table had no date index, so MySQL read every payment of the
 *   hospital through its invoices (83k on the largest) for each total.
 * - hms_doctor_invoice (hospital, process, updated): the dashboard's and the
 *   sales summary's doctor payment totals for a date range read every doctor
 *   invoice of the hospital.
 *
 * Additive only: new indexes, built online (INPLACE, LOCK=NONE).
 * Same statements as step 10 of docs/sql/live-database-updates.sql.
 */
final class Version20261208090000 extends AbstractMigration
{
    public const INDEXES = [
        ['hms_invoice_transaction', 'IDX_HIT_UPDATED', 'updated'],
        ['hms_invoice_transaction', 'IDX_HIT_CREATED', 'created'],
        ['hms_doctor_invoice', 'IDX_HDI_CONFIG_PROCESS_UPDATED', 'hospitalConfig_id, process, updated'],
    ];

    public function getDescription(): string
    {
        return 'Add hospital payment and doctor-invoice date indexes';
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
