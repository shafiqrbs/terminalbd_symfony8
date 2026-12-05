<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * medicine_stock_history is a ledger, so deleting a source line (purchase,
 * sales, return, damage, adjustment, transfer item), a warehouse or a user must
 * not delete ledger rows from the middle of the chain. Those nine foreign keys
 * change from ON DELETE CASCADE to ON DELETE SET NULL. The medicine (item_id)
 * and tenant (medicineConfig_id) keys keep CASCADE.
 *
 * Only this table, created by Version20261201000000, is changed; no column is
 * added, renamed or dropped, and no other table is touched.
 */
final class Version20261205000000 extends AbstractMigration
{
    /** constraint name => [column, referenced table] */
    private const KEYS = [
        'FK_158D3D29FF8E8E14' => ['purchaseItem_id', 'medicine_purchase_item'],
        'FK_158D3D294D03C862' => ['purchaseReturnItem_id', 'medicine_purchase_return_item'],
        'FK_158D3D29615DE49'  => ['salesItem_id', 'medicine_sales_item'],
        'FK_158D3D291554327A' => ['salesReturnItem_id', 'medicine_sales_return'],
        'FK_158D3D29371B9452' => ['damageItem_id', 'medicine_damage'],
        'FK_158D3D291D17E859' => ['wearHouse_id', 'medicine_particular'],
        'FK_158D3D29B161F0A'  => ['itemTransfer_id', 'medicine_transfer_item'],
        'FK_158D3D29EBD88607' => ['adjustmentItem_id', 'medicine_stock_adjustment'],
        'FK_158D3D293174800F' => ['createdBy_id', 'fos_user'],
    ];

    public function getDescription(): string
    {
        return 'medicine_stock_history: source, warehouse and user keys ON DELETE SET NULL';
    }

    public function up(Schema $schema): void
    {
        $this->skipIf(!$schema->hasTable('medicine_stock_history'), 'medicine_stock_history does not exist');
        $this->setKeys('SET NULL');
    }

    public function down(Schema $schema): void
    {
        $this->setKeys('CASCADE');
    }

    private function setKeys(string $rule): void
    {
        foreach (self::KEYS as $name => [$column, $table]) {
            $this->addSql("ALTER TABLE medicine_stock_history DROP FOREIGN KEY {$name}");
            $this->addSql("ALTER TABLE medicine_stock_history ADD CONSTRAINT {$name} FOREIGN KEY ({$column}) REFERENCES {$table} (id) ON DELETE {$rule}");
        }
    }
}
