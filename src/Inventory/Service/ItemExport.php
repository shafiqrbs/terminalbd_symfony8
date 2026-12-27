<?php

declare(strict_types=1);

namespace App\Inventory\Service;

use App\Inventory\Entity\Item;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * The inventory stock item list as CSV or Excel, with the same rows in both.
 */
class ItemExport
{
    private const HEADINGS = [
        'Barcode', 'Model', 'Name', 'Category Name', 'Brand', 'Unit', 'Purchase', 'Purchase Return', 'Sales',
        'Sales Return', 'Damage', 'Remaining', 'Avg Purchase', 'Avg Sales', 'Sales Price',
    ];

    /** The first columns are text, the rest numbers. */
    private const TEXT_COLUMNS = 6;

    /** @param Item[] $items */
    public function csv(array $items): string
    {
        $stream = fopen('php://temp', 'r+');
        fputcsv($stream, self::HEADINGS, escape: '');
        foreach ($items as $item) {
            fputcsv($stream, $this->row($item), escape: '');
        }
        rewind($stream);
        $csv = stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }

    /**
     * @param Item[] $items
     *
     * @return string path of a temporary file; the caller deletes it
     */
    public function xlsx(array $items): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Stock Items');
        $sheet->fromArray(self::HEADINGS);

        $line = 1;
        foreach ($items as $item) {
            ++$line;
            foreach ($this->row($item) as $index => $value) {
                if ($value === null || $value === '') {
                    continue;
                }
                // typed as text: a barcode keeps its leading zeros, "=..." is not a formula
                $sheet->getCell([$index + 1, $line])->setValueExplicit(
                    $value,
                    $index < self::TEXT_COLUMNS ? DataType::TYPE_STRING : DataType::TYPE_NUMERIC,
                );
            }
        }

        $file = tempnam(sys_get_temp_dir(), 'item_export_');
        (new Xlsx($spreadsheet))->save($file);
        $spreadsheet->disconnectWorksheets();

        return $file;
    }

    private function row(Item $item): array
    {
        $master = $item->getMasterItem();

        return [
            $item->getBarcode(),
            $item->getModel(),
            $item->getName(),
            $master->getCategory()?->getName(),
            $item->getBrand()?->getName(),
            $master->getProductUnit()?->getName(),
            $item->getPurchaseQuantity(),
            abs((float) $item->getPurchaseQuantityReturn()),
            abs((float) $item->getSalesQuantity()),
            abs((float) $item->getSalesQuantityReturn()),
            $item->getDamageQuantity(),
            $item->getRemainingQnt(), // the list column; includes stock adjustments
            $item->getAvgPurchasePrice() ?: null, // false without purchases
            $item->getAvgSalesPrice() ?: null,
            $item->getSalesPrice(),
        ];
    }
}
