<?php

namespace App\Exports;

use App\Repositories\InvestorBankMasterRepository;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class InvestorBankMasterExport implements FromQuery, WithHeadings, WithMapping
{
    public function __construct(protected ?string $search = null) {}

    public function query()
    {
        return app(InvestorBankMasterRepository::class)->query($this->search)->orderBy('id');
    }

    public function headings(): array
    {
        return ['Region', 'Bank Name', 'Bank Name Arabic'];
    }

    public function map($row): array
    {
        return [
            $row->banking_region == 2 ? 'International' : 'Local',
            $row->investor_bank_name,
            $row->investor_bank_name_arabic,
        ];
    }
}
