<?php

declare(strict_types=1);

namespace App\Medicine\Service;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Writes medicine stock rows (MedicineStockRepository::findForExport()) to an
 * .xlsx file. The columns are those of the medicine_export_*.xlsx files made by
 * tbd-tenant-backend, so either file can be used in the same place.
 */
class MedicineStockExport
{
    private const HEADINGS = [
        'Barcode', 'Unit', 'ProductName', 'MinQuantity', 'OpeningStock', 'PurchasePrice',
        'SalesPrice', 'Rack', 'Category', 'AveragePurchasePrice', 'AverageSalesPrice', 'Slug',
    ];

    /** @return string path of a temporary file; the caller deletes it */
    public function write(array $rows, bool $withRemaining): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(self::HEADINGS);

        $line = 1;
        foreach ($rows as $row) {
            ++$line;
            // Text cells are typed: a barcode keeps its leading zeros and a
            // name starting with "=" is not read as a formula.
            $texts = [
                'A' => $row['barcode'],
                'B' => $row['unitName'],
                'C' => $row['name'],
                'H' => $row['rackName'],
                'I' => $row['brandName'] ?: $row['accessoriesBrandName'],
                'L' => $row['slug'],
            ];
            $numbers = [
                'D' => $row['minQuantity'],
                'E' => $withRemaining ? $row['remainingQuantity'] : 0,
                'F' => $row['purchasePrice'],
                'G' => $row['salesPrice'],
                'J' => $row['averagePurchasePrice'],
                'K' => $row['averageSalesPrice'],
            ];
            foreach ($texts as $column => $value) {
                if ($value !== null && $value !== '') {
                    $sheet->setCellValueExplicit($column.$line, $value, DataType::TYPE_STRING);
                }
            }
            foreach ($numbers as $column => $value) {
                if ($value !== null) {
                    $sheet->setCellValueExplicit($column.$line, $value, DataType::TYPE_NUMERIC);
                }
            }
        }

        $file = tempnam(sys_get_temp_dir(), 'medicine_export_');
        (new Xlsx($spreadsheet))->save($file);
        $spreadsheet->disconnectWorksheets();

        return $file;
    }
}
