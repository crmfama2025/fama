<?php

namespace App\Services;

use App\Imports\InvestorBankMasterImport;
use App\Repositories\InvestorBankMasterRepository;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;
use Yajra\DataTables\Facades\DataTables;

class InvestorBankMasterService
{
    public function __construct(protected InvestorBankMasterRepository $repo) {}

    public function getAllActive()
    {
        return $this->repo->allActive();
    }

    private function onlyFields(array $data): array
    {
        return [
            'banking_region'            => isset($data['banking_region']) ? (int) $data['banking_region'] : null,
            'investor_bank_name'        => isset($data['investor_bank_name']) ? trim($data['investor_bank_name']) : null,
            'investor_bank_name_arabic' => isset($data['investor_bank_name_arabic']) ? trim($data['investor_bank_name_arabic']) : null,
        ];
    }

    private function validate(array $data, $id = null): void
    {
        $validator = Validator::make($data, [
            'banking_region'            => ['required', Rule::in([1, 2])],
            'investor_bank_name'        => 'required|string|max:255',
            'investor_bank_name_arabic' => 'required|string|max:255',
        ], [
            'banking_region.required'            => 'Please select Local or International bank.',
            'investor_bank_name.required'        => 'Bank name is required.',
            'investor_bank_name_arabic.required' => 'Bank name in Arabic is required.',
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        if ($this->repo->findByName($data['investor_bank_name'], $id ? (int) $id : null, false)) {
            throw ValidationException::withMessages([
                'investor_bank_name' => 'This bank name already exists.',
            ]);
        }
    }

    public function createOrRestore(array $data)
    {
        $data = $this->onlyFields($data);
        $this->validate($data);

        $existing = $this->repo->findByName($data['investor_bank_name']);

        if ($existing && $existing->trashed()) {
            $existing->restore();
            $existing->update($data + ['status' => 1, 'updated_by' => auth()->id()]);
            return $existing;
        }

        return $this->repo->create($data + [
            'status'   => 1,
            'added_by' => auth()->id(),
        ]);
    }

    public function update($id, array $data)
    {
        $data = $this->onlyFields($data);
        $this->validate($data, $id);

        return $this->repo->update((int) $id, $data + ['updated_by' => auth()->id()]);
    }

    public function delete($id)
    {
        return $this->repo->delete((int) $id);
    }

    public function getDataTable(array $filters = [])
    {
        $query = $this->repo->query($filters['search'] ?? null);

        return DataTables::of($query)
            ->addIndexColumn()
            ->editColumn('banking_region', fn($row) => $row->banking_region == 2 ? 'International Bank' : 'Local Bank')
            ->addColumn('action', function ($row) {
                $action = '';

                if (Gate::allows('investor_bank.edit')) {
                    $rowData = e(json_encode([
                        'id'                        => $row->id,
                        'banking_region'            => $row->banking_region,
                        'investor_bank_name'        => $row->investor_bank_name,
                        'investor_bank_name_arabic' => $row->investor_bank_name_arabic,
                    ]));

                    $action .= '<button class="btn btn-info btn-sm" data-toggle="modal"
                                    data-target="#modal-investor-bank"
                                    data-row="' . $rowData . '">Edit</button>';
                }

                if (Gate::allows('investor_bank.delete')) {
                    $action .= '<button class="btn btn-danger btn-sm ml-1" onclick="deleteConf(' . $row->id . ')" type="button">Delete</button>';
                }

                return $action ?: '-';
            })
            ->filter(function () {
                // search already applied in repo->query()
            })
            ->rawColumns(['action'])
            ->toJson();
    }

    public function importExcel($file, $userId): array
    {
        $import = new InvestorBankMasterImport($userId, $this);
        Excel::import($import, $file);

        return ['inserted' => $import->inserted, 'restored' => $import->restored];
    }

    /** used by the importer */
    public function upsertFromImport(array $data, $userId): string
    {
        $existing = $this->repo->findByName($data['investor_bank_name']);

        if ($existing) {
            if (!$existing->trashed()) {
                return 'skipped';
            }
            $existing->restore();
            $existing->update($data + ['status' => 1, 'updated_by' => $userId]);
            return 'restored';
        }

        $this->repo->create($data + ['status' => 1, 'added_by' => $userId]);

        return 'inserted';
    }
    public function getByRegion(int $region)
    {
        return $this->repo->activeByRegion($region);
    }
}
