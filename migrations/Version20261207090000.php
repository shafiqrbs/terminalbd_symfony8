<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Query speed, round 2: three indexes for the hospital pages.
 *
 * - hms_invoice_particular (invoice, particular): the lab report list joins
 *   every invoice line of the hospital to its test; the count read the
 *   lines through the one-column invoice index and then each row.
 * - hms_invoice (hospital, assigned / referred doctor, mode): the doctor
 *   filter dropdowns on the invoice list grouped all of the hospital's
 *   invoices from the table rows (~400 ms each).
 *
 * Additive only: new indexes, built online (INPLACE, LOCK=NONE).
 * Same statements as step 8 of docs/sql/live-database-updates.sql.
 */
final class Version20261207090000 extends AbstractMigration
{
    public const INDEXES = [
        ['hms_invoice_particular', 'IDX_HIP_INVOICE_PARTICULAR', 'hmsInvoice_id, particular_id'],
        ['hms_invoice', 'IDX_HI_CONFIG_ASSIGN_MODE', 'hospitalConfig_id, assignDoctor_id, invoiceMode'],
        ['hms_invoice', 'IDX_HI_CONFIG_REFERRED_MODE', 'hospitalConfig_id, referredDoctor_id, invoiceMode'],
    ];

    public function getDescription(): string
    {
        return 'Add hospital invoice-line and doctor-filter indexes';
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
