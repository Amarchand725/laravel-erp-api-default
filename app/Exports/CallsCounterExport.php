<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class CallsCounterExport implements FromCollection, WithHeadings
{
    protected $data;

    public function __construct($data)
    {
        $this->data = $data;
    }

    public function collection()
    {
        return collect($this->data);
    }

    public function headings(): array
    {
        return [
            'Month',
            'User Name',
            'No. of Dials',
            'Answered Calls',
            'Call Duration',
            'Interested Leads',
            'Lead Gen',
            'Assigned Leads',
            'Sales Approved',
            'Qualified Lead',
            'closing',
        ];
    }
}
