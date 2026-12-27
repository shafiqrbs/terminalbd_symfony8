<?php

declare(strict_types=1);

namespace App\Medicine\Service;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Writes the rows of MedicineVendorRepository::findForOutstandingExport() to an .xlsx file.
 */
class VendorOutstandingExport
{
    private const TEXTS = ['A' => 'company_name', 'B' => 'name', 'C' => 'mobile', 'D' => 'email', 'E' => 'address'];

    /** @return string path of a temporary file; the caller deletes it */
    public function write(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([...array_values(self::TEXTS), 'amount']);

        $line = 1;
        foreach ($rows as $row) {
            ++$line;
            // typed as text: a mobile keeps its leading 0, "=..." is not a formula
            foreach (self::TEXTS as $column => $field) {
                if ($row[$field] !== null && $row[$field] !== '') {
                    $sheet->setCellValueExplicit($column.$line, $row[$field], DataType::TYPE_STRING);
                }
            }
            // the sums are floats: drop noise such as 0.30000000000004
            $sheet->setCellValueExplicit('F'.$line, round((float) $row['amount'], 2), DataType::TYPE_NUMERIC);
        }

        $file = tempnam(sys_get_temp_dir(), 'vendor_export_');
        (new Xlsx($spreadsheet))->save($file);
        $spreadsheet->disconnectWorksheets();

        return $file;
    }
}
