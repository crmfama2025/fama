<?php

namespace App\Imports;

use App\Services\InvestorBankMasterService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class InvestorBankMasterImport implements ToCollection, WithHeadingRow
{
    public int $inserted = 0;
    public int $restored = 0;

    public function __construct(protected $userId, protected InvestorBankMasterService $service) {}

    public function collection(Collection $rows)
    {
        foreach ($rows as $row) {
            $name   = trim((string) ($row['bank_name'] ?? ''));
            $nameAr = trim((string) ($row['bank_name_arabic'] ?? ''));
            $region = strtolower(trim((string) ($row['region'] ?? 'local')));

            if ($name === '' || $nameAr === '') {
                continue;
            }

            $region = (str_contains($region, 'int') || $region === '2') ? 2 : 1;

            $result = $this->service->upsertFromImport([
                'banking_region'            => $region,
                'investor_bank_name'        => $name,
                'investor_bank_name_arabic' => $nameAr,
            ], $this->userId);

            if ($result === 'inserted') $this->inserted++;
            if ($result === 'restored') $this->restored++;
        }
    }
}
