<?php

namespace App\Medicine\Entity;

use App\Medicine\Repository\MedicineStockHistoryRepository;
use App\User\Entity\User;
use DateTime;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;

/**
 * MedicineStockHistory
 *
 * One row per stock movement of a medicine (purchase, purchase return, sale,
 * sales return, damage, transfer, adjustment), with opening/closing quantities.
 * Mirrors App\Business\Entity\BusinessStockHistory (business_stock_history)
 * for the Medicine module. The Business "marketing" link has no Medicine
 * counterpart and is left out. Associations are one-way: no inverse side is
 * added to the linked entities.
 *
 * Ledger rows outlive their source: deleting a source line, warehouse or user
 * sets the link to NULL instead of deleting the row (only the medicine and the
 * tenant cascade). Rows are written by MedicineStockHistoryRepository only.
 */
#[ORM\Table(name: 'medicine_stock_history')]
#[ORM\Entity(repositoryClass: MedicineStockHistoryRepository::class)]
class MedicineStockHistory
{
    #[ORM\Column(name: 'id', type: 'integer')]
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private $id;

    /** Medicine config (tenant) this movement belongs to */
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[ORM\ManyToOne(targetEntity: MedicineConfig::class)]
    private $medicineConfig;

    /** The medicine (stock item) */
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    #[ORM\ManyToOne(targetEntity: MedicineStock::class)]
    private $item;

    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[ORM\ManyToOne(targetEntity: MedicinePurchaseItem::class)]
    private $purchaseItem;

    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[ORM\ManyToOne(targetEntity: MedicinePurchaseReturnItem::class)]
    private $purchaseReturnItem;

    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[ORM\ManyToOne(targetEntity: MedicineSalesItem::class)]
    private $salesItem;

    /** Medicine sales returns are stored per item */
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[ORM\ManyToOne(targetEntity: MedicineSalesReturn::class)]
    private $salesReturnItem;

    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[ORM\ManyToOne(targetEntity: MedicineDamage::class)]
    private $damageItem;

    /** Warehouse: a MedicineParticular, as in MedicineStockHouse */
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[ORM\ManyToOne(targetEntity: MedicineParticular::class)]
    private $wearHouse;

    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[ORM\ManyToOne(targetEntity: MedicineTransferItem::class)]
    private $itemTransfer;

    /** Stock adjustment (plus/minus correction) that caused this movement */
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[ORM\ManyToOne(targetEntity: MedicineStockAdjustment::class)]
    private $adjustmentItem;

    #[Gedmo\Blameable(on: 'create')]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    #[ORM\ManyToOne(targetEntity: User::class)]
    private $createdBy;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private $process;

    #[ORM\Column(type: 'float', nullable: true)]
    private $opening = 0;

    #[ORM\Column(type: 'float', nullable: true)]
    private $quantity = 0;

    #[ORM\Column(type: 'float', nullable: true)]
    private $openingQuantity = 0;

    #[ORM\Column(type: 'float', nullable: true)]
    private $closingQuantity = 0;

    #[ORM\Column(type: 'float', nullable: true)]
    private $purchaseQuantity = 0;

    #[ORM\Column(type: 'float', nullable: true)]
    private $purchaseReturnQuantity = 0;

    #[ORM\Column(type: 'float', nullable: true)]
    private $salesQuantity = 0;

    #[ORM\Column(type: 'float', nullable: true)]
    private $transferQuantity = 0;

    #[ORM\Column(type: 'float', nullable: true)]
    private $adjustmentQuantity = 0;

    #[ORM\Column(type: 'float', nullable: true)]
    private $salesReturnQuantity = 0;

    #[ORM\Column(type: 'float', nullable: true)]
    private $damageQuantity = 0;

    #[ORM\Column(type: 'float', nullable: true)]
    private $bonusQuantity = 0;

    #[ORM\Column(type: 'float', nullable: true)]
    private $bonusSalesQuantity = 0;

    #[ORM\Column(type: 'float', nullable: true)]
    private $spoilQuantity = 0;

    #[ORM\Column(type: 'float', nullable: true)]
    private $salesPrice = 0;

    #[ORM\Column(type: 'float', nullable: true)]
    private $purchasePrice = 0;

    #[Gedmo\Timestampable(on: 'create')]
    #[ORM\Column(name: 'created', type: 'datetime')]
    private $created;

    public function getId()
    {
        return $this->id;
    }

    public function getMedicineConfig(): ?MedicineConfig
    {
        return $this->medicineConfig;
    }

    public function setMedicineConfig(?MedicineConfig $medicineConfig): self
    {
        $this->medicineConfig = $medicineConfig;
        return $this;
    }

    public function getItem(): ?MedicineStock
    {
        return $this->item;
    }

    public function setItem(?MedicineStock $item): self
    {
        $this->item = $item;
        return $this;
    }

    public function getPurchaseItem(): ?MedicinePurchaseItem
    {
        return $this->purchaseItem;
    }

    public function setPurchaseItem(?MedicinePurchaseItem $purchaseItem): self
    {
        $this->purchaseItem = $purchaseItem;
        return $this;
    }

    public function getPurchaseReturnItem(): ?MedicinePurchaseReturnItem
    {
        return $this->purchaseReturnItem;
    }

    public function setPurchaseReturnItem(?MedicinePurchaseReturnItem $purchaseReturnItem): self
    {
        $this->purchaseReturnItem = $purchaseReturnItem;
        return $this;
    }

    public function getSalesItem(): ?MedicineSalesItem
    {
        return $this->salesItem;
    }

    public function setSalesItem(?MedicineSalesItem $salesItem): self
    {
        $this->salesItem = $salesItem;
        return $this;
    }

    public function getSalesReturnItem(): ?MedicineSalesReturn
    {
        return $this->salesReturnItem;
    }

    public function setSalesReturnItem(?MedicineSalesReturn $salesReturnItem): self
    {
        $this->salesReturnItem = $salesReturnItem;
        return $this;
    }

    public function getDamageItem(): ?MedicineDamage
    {
        return $this->damageItem;
    }

    public function setDamageItem(?MedicineDamage $damageItem): self
    {
        $this->damageItem = $damageItem;
        return $this;
    }

    public function getWearHouse(): ?MedicineParticular
    {
        return $this->wearHouse;
    }

    public function setWearHouse(?MedicineParticular $wearHouse): self
    {
        $this->wearHouse = $wearHouse;
        return $this;
    }

    public function getItemTransfer(): ?MedicineTransferItem
    {
        return $this->itemTransfer;
    }

    public function setItemTransfer(?MedicineTransferItem $itemTransfer): self
    {
        $this->itemTransfer = $itemTransfer;
        return $this;
    }

    public function getCreatedBy(): ?User
    {
        return $this->createdBy;
    }

    public function setCreatedBy(?User $createdBy): self
    {
        $this->createdBy = $createdBy;
        return $this;
    }

    public function getProcess(): ?string
    {
        return $this->process;
    }

    public function setProcess($process): self
    {
        $this->process = $process;
        return $this;
    }

    public function getOpening()
    {
        return $this->opening;
    }

    public function setOpening($opening): self
    {
        $this->opening = $opening;
        return $this;
    }

    public function getQuantity()
    {
        return $this->quantity;
    }

    public function setQuantity($quantity): self
    {
        $this->quantity = $quantity;
        return $this;
    }

    public function getOpeningQuantity()
    {
        return $this->openingQuantity;
    }

    public function setOpeningQuantity($openingQuantity): self
    {
        $this->openingQuantity = $openingQuantity;
        return $this;
    }

    public function getClosingQuantity()
    {
        return $this->closingQuantity;
    }

    public function setClosingQuantity($closingQuantity): self
    {
        $this->closingQuantity = $closingQuantity;
        return $this;
    }

    public function getPurchaseQuantity()
    {
        return $this->purchaseQuantity;
    }

    public function setPurchaseQuantity($purchaseQuantity): self
    {
        $this->purchaseQuantity = $purchaseQuantity;
        return $this;
    }

    public function getPurchaseReturnQuantity()
    {
        return $this->purchaseReturnQuantity;
    }

    public function setPurchaseReturnQuantity($purchaseReturnQuantity): self
    {
        $this->purchaseReturnQuantity = $purchaseReturnQuantity;
        return $this;
    }

    public function getSalesQuantity()
    {
        return $this->salesQuantity;
    }

    public function setSalesQuantity($salesQuantity): self
    {
        $this->salesQuantity = $salesQuantity;
        return $this;
    }

    public function getTransferQuantity()
    {
        return $this->transferQuantity;
    }

    public function setTransferQuantity($transferQuantity): self
    {
        $this->transferQuantity = $transferQuantity;
        return $this;
    }

    public function getSalesReturnQuantity()
    {
        return $this->salesReturnQuantity;
    }

    public function setSalesReturnQuantity($salesReturnQuantity): self
    {
        $this->salesReturnQuantity = $salesReturnQuantity;
        return $this;
    }

    public function getDamageQuantity()
    {
        return $this->damageQuantity;
    }

    public function setDamageQuantity($damageQuantity): self
    {
        $this->damageQuantity = $damageQuantity;
        return $this;
    }

    public function getBonusQuantity()
    {
        return $this->bonusQuantity;
    }

    public function setBonusQuantity($bonusQuantity): self
    {
        $this->bonusQuantity = $bonusQuantity;
        return $this;
    }

    public function getBonusSalesQuantity()
    {
        return $this->bonusSalesQuantity;
    }

    public function setBonusSalesQuantity($bonusSalesQuantity): self
    {
        $this->bonusSalesQuantity = $bonusSalesQuantity;
        return $this;
    }

    public function getSpoilQuantity()
    {
        return $this->spoilQuantity;
    }

    public function setSpoilQuantity($spoilQuantity): self
    {
        $this->spoilQuantity = $spoilQuantity;
        return $this;
    }

    public function getSalesPrice()
    {
        return $this->salesPrice;
    }

    public function setSalesPrice($salesPrice): self
    {
        $this->salesPrice = $salesPrice;
        return $this;
    }

    public function getPurchasePrice()
    {
        return $this->purchasePrice;
    }

    public function setPurchasePrice($purchasePrice): self
    {
        $this->purchasePrice = $purchasePrice;
        return $this;
    }

    public function getCreated(): ?DateTime
    {
        return $this->created;
    }

    public function setCreated(?DateTime $created): self
    {
        $this->created = $created;
        return $this;
    }

    public function getAdjustmentItem(): ?MedicineStockAdjustment
    {
        return $this->adjustmentItem;
    }

    public function setAdjustmentItem(?MedicineStockAdjustment $adjustmentItem): self
    {
        $this->adjustmentItem = $adjustmentItem;
        return $this;
    }

    public function getAdjustmentQuantity()
    {
        return $this->adjustmentQuantity;
    }

    public function setAdjustmentQuantity($adjustmentQuantity): self
    {
        $this->adjustmentQuantity = $adjustmentQuantity;
        return $this;
    }
}
