<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Query speed, round 2: composite (store, filter, date) indexes on the big
 * tables. They only had one-column foreign-key indexes, so every cash page,
 * sales list and report read all of a store's rows (AccountCash: 750k rows
 * for one store, ~1.8 s per query), and every POS sale paid ~1 s for each
 * MAX(code) lookup in the invoice-number listeners.
 *
 * Several indexes end in the summed columns (debit, credit, totalAmount,
 * amount, quantity) so the balance queries read the index alone.
 *
 * Additive only: new indexes, built online (INPLACE, LOCK=NONE).
 * Same statements as step 7 of docs/sql/live-database-updates.sql.
 */
final class Version20261206090000 extends AbstractMigration
{
    public const INDEXES = [
        // Cash pages, opening balance, overview, list count (method IN + date range)
        ['AccountCash', 'IDX_AC_OPTION_METHOD_UPDATED', 'globalOption_id, transactionMethod_id, updated, debit, credit'],
        // Daily/monthly cash by head, lastInsertCash on every cash insert
        ['AccountCash', 'IDX_AC_OPTION_HEAD_UPDATED', 'globalOption_id, processHead, updated, debit, credit'],
        // Opening balance of all methods (monthly / yearly cash report)
        ['AccountCash', 'IDX_AC_OPTION_UPDATED', 'globalOption_id, updated, debit, credit'],

        // Sales receive overview, customer summaries, date-ranged lists
        ['account_sales', 'IDX_AS_OPTION_PROCESS_UPDATED', 'globalOption_id, process, updated'],
        // Customer balance after every sale, outstanding reports
        ['account_sales', 'IDX_AS_OPTION_CUSTOMER', 'globalOption_id, customer_id, process, totalAmount, amount'],
        // Invoice-number listener: MAX(code) for the month on every insert
        ['account_sales', 'IDX_AS_OPTION_UPDATED_CODE', 'globalOption_id, updated, code'],
        // "Process head" and "created by" filter dropdowns on the sales list
        ['account_sales', 'IDX_AS_OPTION_HEAD', 'globalOption_id, processHead'],
        ['account_sales', 'IDX_AS_OPTION_CREATEDBY', 'globalOption_id, createdBy_id'],

        // Sales list (no process filter, ORDER BY created), top items
        ['medicine_sales', 'IDX_MS_CONFIG_CREATED', 'medicineConfig_id, created'],
        // Invoice-number listener
        ['medicine_sales', 'IDX_MS_CONFIG_UPDATED_CODE', 'medicineConfig_id, updated, code'],
        // Android sync: one lookup per uploaded sale line
        ['medicine_sales', 'IDX_MS_CONFIG_DEVICE', 'medicineConfig_id, deviceSalesId'],
        // Stock sold quantity, re-summed for every sale line
        ['medicine_sales_item', 'IDX_MSI_STOCK_QTY', 'medicineStock_id, quantity'],

        // Purchase list and reports, invoice-number listener, Android sync
        ['medicine_purchase', 'IDX_MP_CONFIG_PROCESS_CREATED', 'medicineConfig_id, process, created'],
        ['medicine_purchase', 'IDX_MP_CONFIG_CREATED', 'medicineConfig_id, created'],
        ['medicine_purchase', 'IDX_MP_CONFIG_UPDATED_CODE', 'medicineConfig_id, updated, code'],
        ['medicine_purchase', 'IDX_MP_CONFIG_DEVICE', 'medicineConfig_id, devicePurchaseId'],

        // Purchase search uses updated; vendor balance after every purchase
        ['account_purchase', 'IDX_AP_OPTION_PROCESS_UPDATED', 'globalOption_id, process, updated'],
        ['account_purchase', 'IDX_AP_OPTION_COMPANY', 'globalOption_id, companyName'],
        ['account_purchase', 'IDX_AP_OPTION_UPDATED_CODE', 'globalOption_id, updated, code'],

        // Hospital invoice list, process counts, invoice-number listener, filters
        ['hms_invoice', 'IDX_HI_CONFIG_MODE_PROCESS_CREATED', 'hospitalConfig_id, invoiceMode, process, created'],
        ['hms_invoice', 'IDX_HI_CONFIG_UPDATED_CODE', 'hospitalConfig_id, updated, code'],
        ['hms_invoice', 'IDX_HI_CONFIG_CREATEDBY', 'hospitalConfig_id, createdBy_id'],

        // POS / hospital customer lookup by mobile and by customer code
        ['Customer', 'IDX_CUST_OPTION_MOBILE', 'globalOption_id, mobile'],
        ['Customer', 'IDX_CUST_OPTION_CUSTOMERID', 'globalOption_id, customerId'],
    ];

    public function getDescription(): string
    {
        return 'Add composite store/date indexes on the large sales, cash and invoice tables';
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
