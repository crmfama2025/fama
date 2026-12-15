<?php

namespace App\Repositories;

use App\Models\InvestorBankMaster;

class InvestorBankMasterRepository
{
    public function query(?string $search = null)
    {
        return InvestorBankMaster::query()
            ->when($search, function ($q, $s) {
                $q->where(function ($w) use ($s) {
                    $w->where('investor_bank_name', 'like', "%{$s}%")
                        ->orWhere('investor_bank_name_arabic', 'like', "%{$s}%");
                });
            });
    }

    public function allActive()
    {
        return InvestorBankMaster::where('status', 1)->orderBy('investor_bank_name')->get();
    }

    public function find(int $id)
    {
        return InvestorBankMaster::findOrFail($id);
    }

    public function findByName(string $name, ?int $ignoreId = null, bool $withTrashed = true)
    {
        $q = $withTrashed ? InvestorBankMaster::withTrashed() : InvestorBankMaster::query();

        return $q->where('investor_bank_name', $name)
            ->when($ignoreId, fn($q) => $q->where('id', '!=', $ignoreId))
            ->first();
    }

    public function create(array $data)
    {
        return InvestorBankMaster::create($data);
    }

    public function update(int $id, array $data)
    {
        $bank = $this->find($id);
        $bank->update($data);

        return $bank;
    }

    public function delete(int $id)
    {
        return $this->find($id)->delete();
    }
    public function activeByRegion(int $region)
    {
        return InvestorBankMaster::where('status', 1)
            ->where('banking_region', $region)
            ->orderBy('investor_bank_name')
            ->get(['id', 'investor_bank_name', 'investor_bank_name_arabic']);
    }
}
