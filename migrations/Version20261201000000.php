<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Creates medicine_stock_history (App\Medicine\Entity\MedicineStockHistory),
 * the Medicine counterpart of business_stock_history. Additive only: one new
 * table and its foreign keys; no existing table is changed.
 */
final class Version20261201000000 extends AbstractMigration
{
    public function getDescription(): string
    {
        return 'Create medicine_stock_history (MedicineStockHistory)';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf($schema->hasTable('medicine_stock_history'), 'medicine_stock_history already exists');
        $this->addSql('CREATE TABLE medicine_stock_history (id INT AUTO_INCREMENT NOT NULL, process VARCHAR(255) DEFAULT NULL, opening DOUBLE PRECISION DEFAULT NULL, quantity DOUBLE PRECISION DEFAULT NULL, openingQuantity DOUBLE PRECISION DEFAULT NULL, closingQuantity DOUBLE PRECISION DEFAULT NULL, purchaseQuantity DOUBLE PRECISION DEFAULT NULL, purchaseReturnQuantity DOUBLE PRECISION DEFAULT NULL, salesQuantity DOUBLE PRECISION DEFAULT NULL, transferQuantity DOUBLE PRECISION DEFAULT NULL, salesReturnQuantity DOUBLE PRECISION DEFAULT NULL, damageQuantity DOUBLE PRECISION DEFAULT NULL, bonusQuantity DOUBLE PRECISION DEFAULT NULL, bonusSalesQuantity DOUBLE PRECISION DEFAULT NULL, spoilQuantity DOUBLE PRECISION DEFAULT NULL, adjustmentQuantity DOUBLE PRECISION DEFAULT NULL, salesPrice DOUBLE PRECISION DEFAULT NULL, purchasePrice DOUBLE PRECISION DEFAULT NULL, created DATETIME NOT NULL, medicineConfig_id INT DEFAULT NULL, item_id INT DEFAULT NULL, purchaseItem_id INT DEFAULT NULL, purchaseReturnItem_id INT DEFAULT NULL, salesItem_id BIGINT DEFAULT NULL, salesReturnItem_id INT DEFAULT NULL, damageItem_id INT DEFAULT NULL, wearHouse_id INT DEFAULT NULL, itemTransfer_id INT DEFAULT NULL, adjustmentItem_id INT DEFAULT NULL, createdBy_id INT DEFAULT NULL, INDEX IDX_158D3D2972E80754 (medicineConfig_id), INDEX IDX_158D3D29126F525E (item_id), INDEX IDX_158D3D29FF8E8E14 (purchaseItem_id), INDEX IDX_158D3D294D03C862 (purchaseReturnItem_id), INDEX IDX_158D3D29615DE49 (salesItem_id), INDEX IDX_158D3D291554327A (salesReturnItem_id), INDEX IDX_158D3D29371B9452 (damageItem_id), INDEX IDX_158D3D291D17E859 (wearHouse_id), INDEX IDX_158D3D29B161F0A (itemTransfer_id), INDEX IDX_158D3D29EBD88607 (adjustmentItem_id), INDEX IDX_158D3D293174800F (createdBy_id), PRIMARY KEY (id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci`');
        $this->addSql('ALTER TABLE medicine_stock_history ADD CONSTRAINT FK_158D3D2972E80754 FOREIGN KEY (medicineConfig_id) REFERENCES medicine_config (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE medicine_stock_history ADD CONSTRAINT FK_158D3D29126F525E FOREIGN KEY (item_id) REFERENCES medicine_stock (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE medicine_stock_history ADD CONSTRAINT FK_158D3D29FF8E8E14 FOREIGN KEY (purchaseItem_id) REFERENCES medicine_purchase_item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE medicine_stock_history ADD CONSTRAINT FK_158D3D294D03C862 FOREIGN KEY (purchaseReturnItem_id) REFERENCES medicine_purchase_return_item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE medicine_stock_history ADD CONSTRAINT FK_158D3D29615DE49 FOREIGN KEY (salesItem_id) REFERENCES medicine_sales_item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE medicine_stock_history ADD CONSTRAINT FK_158D3D291554327A FOREIGN KEY (salesReturnItem_id) REFERENCES medicine_sales_return (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE medicine_stock_history ADD CONSTRAINT FK_158D3D29371B9452 FOREIGN KEY (damageItem_id) REFERENCES medicine_damage (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE medicine_stock_history ADD CONSTRAINT FK_158D3D291D17E859 FOREIGN KEY (wearHouse_id) REFERENCES medicine_particular (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE medicine_stock_history ADD CONSTRAINT FK_158D3D29B161F0A FOREIGN KEY (itemTransfer_id) REFERENCES medicine_transfer_item (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE medicine_stock_history ADD CONSTRAINT FK_158D3D29EBD88607 FOREIGN KEY (adjustmentItem_id) REFERENCES medicine_stock_adjustment (id) ON DELETE CASCADE');
        $this->addSql('ALTER TABLE medicine_stock_history ADD CONSTRAINT FK_158D3D293174800F FOREIGN KEY (createdBy_id) REFERENCES fos_user (id) ON DELETE CASCADE');
    }

    public function down(Schema $schema): void
    {
        $this->addSql('DROP TABLE medicine_stock_history');
    }
}
