<?php

declare(strict_types=1);

namespace App\DomainUser\Service;

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Writes the rows of CustomerRepository::findForOutstandingExport() to an .xlsx file.
 */
class CustomerOutstandingExport
{
    private const TEXTS = ['A' => 'name', 'B' => 'mobile', 'C' => 'email', 'D' => 'address'];
    private const AMOUNTS = ['E' => 'totalAmount', 'F' => 'receive', 'G' => 'amount'];

    /** @return string path of a temporary file; the caller deletes it */
    public function write(array $rows, bool $withOutstanding): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(array_values(self::TEXTS + self::AMOUNTS));

        $line = 1;
        foreach ($rows as $row) {
            ++$line;
            $row['mobile'] = self::mobile((string) $row['mobile']);
            // typed as text: a mobile keeps its leading 0, "=..." is not a formula
            foreach (self::TEXTS as $column => $field) {
                if ($row[$field] !== null && $row[$field] !== '') {
                    $sheet->setCellValueExplicit($column.$line, $row[$field], DataType::TYPE_STRING);
                }
            }
            foreach (self::AMOUNTS as $column => $field) {
                $sheet->setCellValueExplicit($column.$line, $withOutstanding ? $row[$field] : 0, DataType::TYPE_NUMERIC);
            }
        }

        $file = tempnam(sys_get_temp_dir(), 'customer_export_');
        (new Xlsx($spreadsheet))->save($file);
        $spreadsheet->disconnectWorksheets();

        return $file;
    }

    /** Every mobile starts with 0; +88017... and 88017... become 017... */
    public static function mobile(string $mobile): string
    {
        if (preg_match('/^\+?880?(1\d{9})$/', $mobile, $match)) {
            return '0'.$match[1];
        }

        return $mobile === '' || $mobile[0] === '0' ? $mobile : '0'.$mobile;
    }
}
