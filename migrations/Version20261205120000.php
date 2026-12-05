<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * AccountCashFlow ledger (docs/plans/account-cash-flow.md, step 1): creates
 * account_cash_flow (one row per money movement of an account, with opening
 * and closing amounts) and account_cash_flow_balance (current closing and lock
 * row per ledger).
 *
 * Additive only: two new tables, no existing table or column is touched.
 * Ledger rows outlive their account, method and user (ON DELETE SET NULL);
 * only the store (GlobalOption) cascades.
 */
final class Version20261205120000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create account_cash_flow and account_cash_flow_balance';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf($schema->hasTable('account_cash_flow'), 'account_cash_flow already exists');

        $this->addSql('CREATE TABLE account_cash_flow (id INT AUTO_INCREMENT NOT NULL, ledgerKey VARCHAR(30) NOT NULL, accountCashId INT DEFAULT NULL, processHead VARCHAR(50) DEFAULT NULL, transactionType VARCHAR(50) DEFAULT NULL, entryType VARCHAR(20) NOT NULL, openingAmount NUMERIC(16, 2) NOT NULL, debit NUMERIC(16, 2) NOT NULL, credit NUMERIC(16, 2) NOT NULL, closingAmount NUMERIC(16, 2) NOT NULL, contraType VARCHAR(20) DEFAULT NULL, contraId INT DEFAULT NULL, contraName VARCHAR(255) DEFAULT NULL, accountRefNo VARCHAR(50) DEFAULT NULL, transactionDate DATETIME DEFAULT NULL, created DATETIME NOT NULL, globalOption_id INT DEFAULT NULL, transactionMethod_id INT DEFAULT NULL, accountBank_id INT DEFAULT NULL, accountMobileBank_id INT DEFAULT NULL, createdBy_id INT DEFAULT NULL, INDEX IDX_4D3CC746DC938C82 (globalOption_id), INDEX IDX_4D3CC746FBCBD7CC (transactionMethod_id), INDEX IDX_4D3CC74672EB2D (accountBank_id), INDEX IDX_4D3CC746289FF14E (accountMobileBank_id), INDEX IDX_4D3CC7463174800F (createdBy_id), INDEX IDX_ACF_LEDGER (globalOption_id, ledgerKey, id), INDEX IDX_ACF_LEDGER_DATE (globalOption_id, ledgerKey, transactionDate), INDEX IDX_ACF_SOURCE (accountCashId), INDEX IDX_ACF_STORE_DATE (globalOption_id, transactionDate), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE account_cash_flow_balance (id INT AUTO_INCREMENT NOT NULL, ledgerKey VARCHAR(30) NOT NULL, closingAmount NUMERIC(16, 2) NOT NULL, lastFlowId INT DEFAULT NULL, updated DATETIME DEFAULT NULL, globalOption_id INT DEFAULT NULL, INDEX IDX_ED2FCFC2DC938C82 (globalOption_id), UNIQUE INDEX UNIQ_ACFB_LEDGER (globalOption_id, ledgerKey), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE account_cash_flow ADD CONSTRAINT FK_4D3CC746DC938C82 FOREIGN KEY (globalOption_id) REFERENCES GlobalOption (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE account_cash_flow ADD CONSTRAINT FK_4D3CC746FBCBD7CC FOREIGN KEY (transactionMethod_id) REFERENCES TransactionMethod (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE account_cash_flow ADD CONSTRAINT FK_4D3CC74672EB2D FOREIGN KEY (accountBank_id) REFERENCES account_bank (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE account_cash_flow ADD CONSTRAINT FK_4D3CC746289FF14E FOREIGN KEY (accountMobileBank_id) REFERENCES account_mobile_bank (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE account_cash_flow ADD CONSTRAINT FK_4D3CC7463174800F FOREIGN KEY (createdBy_id) REFERENCES fos_user (id) ON DELETE SET NULL');
        $this->addSql('ALTER TABLE account_cash_flow_balance ADD CONSTRAINT FK_ED2FCFC2DC938C82 FOREIGN KEY (globalOption_id) REFERENCES GlobalOption (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE account_cash_flow_balance');
        $this->addSql('DROP TABLE account_cash_flow');
    }
}
