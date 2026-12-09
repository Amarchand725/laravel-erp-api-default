<?php

namespace App\Imports;

use PhpOffice\PhpSpreadsheet\IOFactory;

class LeadsImport
{
    public function import($file)
    {
        $spreadsheet = IOFactory::load($file);
        
        foreach ($spreadsheet->getSheetNames() as $index => $sheetName) {
            $sheet = $spreadsheet->getSheet($index);
            $rows = $sheet->toArray();

            (new LeadsSheetImport($sheetName))
                ->collection(collect($rows));
        }
    }
}