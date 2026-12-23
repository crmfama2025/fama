<?php

namespace App\Repositories\Contracts;

use App\Models\Contract;
use App\Models\ContractUnitDetail;
use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class ContractRepository
{
    public function all()
    {
        return Contract::all();
    }

    public function find($id)
    {

        $contract =  Contract::with(
            'contract_detail',
            'contract_rentals.installment',
            'contract_documents',
            'contract_otc',
            'contract_payments.contractPaymentDetails.payment_mode',
            'contract_payments.contractPaymentDetails.bank',
            'contract_payments.contractPaymentDetails.contractPayableClears',
            'contract_payments.installment',
            'contract_unit.contractUnitDetails.contractSubUnitDetails',
            'contract_unit_details.property_type',
            'contract_unit_details.unit_type',
            'contract_unit_details.unit_status',
            'company',
            'area',
            'locality',
            'vendor',
            'property',
            'contract_type',
            'children',
            'parent',
            'contract_scope',
            'contract_unit'
        )->findOrFail($id);

        return $contract;
    }

    public function getAllDataById($id)
    {
        $contract = $this->find($id);
        // Get unique values per column for this project
        $totals = ContractUnitDetail::select(
            DB::raw('MAX(rent_per_partition) as rent_per_partition'),
            DB::raw('MAX(rent_per_bedspace) as rent_per_bedspace'),
            DB::raw('MAX(rent_per_room) as rent_per_room'),
            DB::raw('MAX(rent_per_flat) as rent_per_flat')
        )
            ->where('contract_id', $id)
            ->first();


        // Merge totals into the contract object
        $contract->totals = [
            'prj_rent_per_partition' => $totals->rent_per_partition ?? 0,
            'prj_rent_per_bedspace'  => $totals->rent_per_bedspace ?? 0,
            'prj_rent_per_room'      => $totals->rent_per_room ?? 0,
            'prj_rent_per_flat'      => $totals->rent_per_flat ?? 0,
        ];

        return $contract;
    }

    public function findId($data)
    {
        return Contract::where($data)->first();
    }

    public function create(array $data)
    {
        // dd($data);
        return Contract::create($data);
    }

    public function update($id, array $data)
    {
        $contract = $this->find($id);
        if (
            array_key_exists('indirect_contract_id', $data) &&
            (int) $contract->indirect_contract_id !== (int) $data['indirect_contract_id']
        ) {
            if ((int) $contract->indirect_contract_id > 0) {
                $indirect = $this->find($contract->indirect_contract_id);
                $indirect->update([
                    'is_indirect_contract' => 0
                ]);
            }
        }
        $contract->update($data);
        return $contract;
    }
    public function delete($id)
    {
        return DB::transaction(function () use ($id) {
            $contract = $this->find($id);

            //  Update parent before delete
            if (!empty($contract->parent_contract_id)) {
                $contract->parent()->update([
                    'contract_renewal_status' => 0
                ]);
            }

            $contract->deleted_by = auth()->user()->id;
            $contract->save();
            return $contract->delete();
        });
    }

    // public function checkIfExist($data)
    // {
    //     $existing = Contract::withTrashed()
    //         ->where('contract_name', $data['contract_name'])
    //         ->first();

    //     if ($existing && $existing->trashed()) {
    //         // $existing->restore();
    //         return $existing;
    //     }
    // }

    public function getQuery(array $filters = []): Builder
    {

        $query = Contract::query()
            ->select([
                'contracts.*',
                'properties.property_name',
                'vendors.vendor_name',
                'contract_details.start_date',
                'contract_details.end_date',
                'companies.company_name',
                'contract_units.no_of_units',
                'contract_units.business_type',
                'contract_units.building_type',
                'contract_units.floor_type',
                'contract_rentals.roi_perc',
                'contract_rentals.expected_profit',
                // $statusText
            ])
            ->join('contract_details', 'contract_details.contract_id', '=', 'contracts.id')
            ->join('properties', 'properties.id', '=', 'contracts.property_id')
            ->join('vendors', 'vendors.id', '=', 'contracts.vendor_id')
            ->join('localities', 'localities.id', '=', 'contracts.locality_id')
            ->join('areas', 'areas.id', '=', 'contracts.area_id')
            ->join('companies', 'companies.id', '=', 'contracts.company_id')
            ->join('contract_types', 'contract_types.id', '=', 'contracts.contract_type_id')
            ->leftJoin('contract_units', 'contract_units.contract_id', '=', 'contracts.id')
            ->leftJoin('contract_rentals', 'contract_rentals.contract_id', '=', 'contracts.id');

        // if (!empty($filters['search'])) {
        //     $search     = trim($filters['search']);
        //     $like       = '%' . $search . '%';
        //     $searchLike = '%' . str_replace('-', '%', $search) . '%';

        //     $query->where(function ($main) use ($like, $searchLike) {
        //         $main->where('project_code', 'like', $like)
        //             ->orWhereRaw("CONCAT('P-', project_number) LIKE ?", [$like])

        //             ->orWhereHas('company', fn($q) => $q->where('company_name', 'like', $like))
        //             ->orWhereHas('vendor', fn($q) => $q->where('vendor_name', 'like', $like))

        //             ->orWhereHas('addedBy', function ($q) use ($like) {
        //                 $q->where('first_name', 'like', $like)
        //                     ->orWhere('last_name', 'like', $like);
        //             })
        //             ->orWhereHas('contract_type', function ($q) use ($like) {
        //                 $q->where('contract_type', 'like', $like)
        //                     ->orWhere('shortcode', 'like', $like);
        //             })
        //             ->orWhereHas('contract_detail', function ($q) use ($searchLike) {
        //                 $q->where('start_date', 'like', $searchLike)
        //                     ->orWhere('end_date', 'like', $searchLike);
        //             })
        //             ->orWhereHas('contract_unit', function ($q) use ($like) {
        //                 $q->where(function ($sub) use ($like) {
        //                     $sub->whereRaw("IF(business_type = 1, 'B2B', IF(business_type = 2, 'B2C', '')) LIKE ?", [$like])
        //                         ->orWhereRaw("IF(building_type = 1, 'Full Building', '') LIKE ?", [$like])
        //                         ->orWhereRaw("IF(floor_type = 1, 'Full Floor', '') LIKE ?", [$like]);
        //                 });
        //             })
        //             ->orWhereHas('contract_rentals', function ($q) use ($like) {
        //                 $q->where('roi_perc', 'like', $like)
        //                     ->orWhere('expected_profit', 'like', $like);
        //             })
        //             ->orWhereHas('locality', fn($q) => $q->where('locality_name', 'like', $like))
        //             ->orWhereHas('property', fn($q) => $q->where('property_name', 'like', $like))

        //             ->orWhereRaw("
        //         CASE
        //             WHEN contract_status = 0 THEN 'Pending'
        //             WHEN contract_status = 1 THEN 'Processing'
        //             WHEN contract_status = 2 THEN 'Approved'
        //             WHEN contract_status = 3 THEN 'Rejected'
        //             WHEN contract_status = 4 THEN 'Approval Pending'
        //             WHEN contract_status = 5 THEN 'Approval on Hold'
        //             WHEN contract_status = 6 THEN 'Partially Signed'
        //             WHEN contract_status = 7 THEN 'Fully Signed'
        //             WHEN contract_status = 8 THEN 'Expired'
        //             WHEN contract_status = 9 THEN 'Terminated'
        //         END LIKE ?
        //     ", [$like])
        //             ->orWhereRaw("
        //         CASE
        //             WHEN indirect_status = 1 THEN 'indirect'
        //         END LIKE ?
        //     ", [$like])
        //             ->orWhereRaw("
        //         CASE
        //             WHEN renew_reject_status = 1 THEN 'Rejected Renewal'
        //             WHEN parent_contract_id > 0 THEN 'Renewal'
        //             ELSE 'New'
        //         END LIKE ?
        //     ", [$like])
        //             ->orWhereRaw("
        //         CASE
        //             WHEN is_agreement_added = 0 THEN 'Not Added'
        //             WHEN is_agreement_added = 1 THEN 'Agreement Added'
        //         END LIKE ?
        //     ", [$like])

        //             ->orWhereRaw("CAST(contracts.id AS CHAR) LIKE ?", [$like]);
        //     });
        // }
        // if (!empty($filters['search'])) {

        //     $search = trim($filters['search']);
        //     $searchLike = str_replace('-', '%', $search);

        //     $query->where('project_code', 'like', '%' . $filters['search'] . '%')
        //         ->orWhereRaw("CONCAT('P-', project_number) LIKE ?", ['%' . $filters['search'] . '%'])

        //         ->orWhereHas('company', function ($q) use ($filters) {
        //             $q->where('company_name', 'like', '%' . $filters['search'] . '%');
        //         })
        //         // ->orWhereHas('indirectCompany', function ($q) use ($filters) {
        //         //     $q->where('company_name', 'like', '%' . $filters['search'] . '%');
        //         // })
        //         ->orWhereHas('vendor', function ($q) use ($filters) {
        //             $q->where('vendor_name', 'like', '%' . $filters['search'] . '%');
        //         })
        //         ->orWhereHas('addedBy', function ($q) use ($filters) {
        //             $q->where('first_name', 'like', '%' . $filters['search'] . '%')
        //                 ->orWhere('last_name', 'like', '%' . $filters['search'] . '%');
        //         })
        //         ->orWhereHas('contract_type', function ($q) use ($filters) {
        //             $q->where('contract_type', 'like', '%' . $filters['search'] . '%')
        //                 ->orWhere('shortcode', 'like', '%' . $filters['search'] . '%');
        //         })
        //         ->orWhereHas('contract_detail', function ($q) use ($filters, $searchLike) {
        //             $q->where('start_date', 'like', "%{$searchLike}%")
        //                 ->orWhere('end_date', 'like', "%{$searchLike}%");
        //         })
        //         ->orWhereHas('contract_unit', function ($q) use ($filters) {
        //             $search = '%' . $filters['search'] . '%';

        //             $q->where(function ($query) use ($search) {
        //                 $query->whereRaw("IF(business_type = 1, 'B2B', IF(business_type = 2, 'B2C', '')) LIKE ?", [$search])
        //                     ->orWhereRaw("IF(building_type = 1, 'Full Building', '') LIKE ?", [$search])
        //                     ->orWhereRaw("IF(floor_type = 1, 'Full Floor', '') LIKE ?", [$search]);
        //             });
        //         })
        //         ->orWhereHas('contract_rentals', function ($q) use ($filters) {
        //             $q->where('roi_perc', 'like', '%' . $filters['search'] . '%')
        //                 ->orWhere('expected_profit', 'like', '%' . $filters['search'] . '%');
        //         })
        //         ->orWhereHas('locality', function ($q) use ($filters) {
        //             $q->where('locality_name', 'like', '%' . $filters['search'] . '%');
        //         })
        //         ->orWhereHas('property', function ($q) use ($filters) {
        //             $q->where('property_name', 'like', '%' . $filters['search'] . '%');
        //         })
        //         ->orWhereRaw("
        //             CASE
        //                 WHEN contract_status = 0 THEN 'Pending'
        //                 WHEN contract_status = 1 THEN 'Processing'
        //                 WHEN contract_status = 2 THEN 'Approved'
        //                 WHEN contract_status = 3 THEN 'Rejected'
        //                 WHEN contract_status = 4 THEN 'Approval Pending'
        //                 WHEN contract_status = 5 THEN 'Approval on Hold'
        //                 WHEN contract_status = 6 THEN 'Partially Signed'
        //                 WHEN contract_status = 7 THEN 'Fully Signed'
        //                 WHEN contract_status = 8 THEN 'Expired'
        //                 WHEN contract_status = 9 THEN 'Terminated'
        //             END LIKE ?
        //         ", ['%' . $filters['search'] . '%'])
        //         ->orWhereRaw("
        //             CASE
        //                 WHEN indirect_status = 1 THEN 'indirect'

        //             END LIKE ?
        //         ", ['%' . $filters['search'] . '%'])
        //         ->orWhereRaw("
        //             CASE
        //                 WHEN renew_reject_status = 1 THEN 'Rejected Renewal'
        //                 WHEN parent_contract_id > 0 THEN 'Renewal'
        //                 ELSE 'New'
        //             END LIKE ?
        //         ", ['%' . $filters['search'] . '%'])
        //         ->orWhereRaw("
        //             CASE
        //                 WHEN is_agreement_added = 0 THEN 'Not Added'
        //                 WHEN is_agreement_added = 1 THEN 'Agreement Added'

        //             END LIKE ?
        //         ", ['%' . $filters['search'] . '%'])

        //         ->orWhereRaw("CAST(contracts.id AS CHAR) LIKE ?", ['%' . $filters['search'] . '%']);
        // }



        if (!empty($filters['companyId'])) {
            $query->Where('contracts.company_id', $filters['companyId']);
        }

        if (!empty($filters['contractId'])) {
            $query->Where('contracts.id', $filters['contractId']);
        }

        if (!empty($filters['startDate'])) {
            $query->Where('contract_details.start_date', '>=', $filters['startDate']);
        }

        if (!empty($filters['endDate'])) {
            $query->Where('contract_details.end_date', '<=', $filters['endDate']);
        }
        $query->vendorUpload($filters['uploadStatus'] ?? null)
            ->signedStatus($filters['signStatus'] ?? null)
            ->agreementStatus($filters['agreementStatus'] ?? null);


        return $query;
    }

    public function applySearch(Builder $query, ?string $search): Builder
    {
        if (empty($search)) {
            return $query;
        }

        $search     = trim($search);
        $like       = '%' . $search . '%';
        $searchLike = '%' . str_replace('-', '%', $search) . '%';

        return $query->where(function ($main) use ($like, $searchLike) {
            $main->where('project_code', 'like', $like)
                ->orWhereRaw("CONCAT('P-', project_number) LIKE ?", [$like])

                ->orWhereHas('company', fn($q) => $q->where('company_name', 'like', $like))
                ->orWhereHas('vendor', fn($q) => $q->where('vendor_name', 'like', $like))

                ->orWhereHas('addedBy', function ($q) use ($like) {
                    $q->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like);
                })
                ->orWhereHas('contract_type', function ($q) use ($like) {
                    $q->where('contract_type', 'like', $like)
                        ->orWhere('shortcode', 'like', $like);
                })
                ->orWhereHas('contract_detail', function ($q) use ($searchLike) {
                    $q->where('start_date', 'like', $searchLike)
                        ->orWhere('end_date', 'like', $searchLike);
                })
                ->orWhereHas('contract_unit', function ($q) use ($like) {
                    $q->where(function ($sub) use ($like) {
                        $sub->whereRaw("IF(business_type = 1, 'B2B', IF(business_type = 2, 'B2C', '')) LIKE ?", [$like])
                            ->orWhereRaw("IF(building_type = 1, 'Full Building', '') LIKE ?", [$like])
                            ->orWhereRaw("IF(floor_type = 1, 'Full Floor', '') LIKE ?", [$like]);
                    });
                })
                ->orWhereHas('contract_rentals', function ($q) use ($like) {
                    $q->where('roi_perc', 'like', $like)
                        ->orWhere('expected_profit', 'like', $like);
                })
                ->orWhereHas('locality', fn($q) => $q->where('locality_name', 'like', $like))
                ->orWhereHas('property', fn($q) => $q->where('property_name', 'like', $like))

                ->orWhereRaw("
                CASE
                    WHEN contract_status = 0 THEN 'Pending'
                    WHEN contract_status = 1 THEN 'Processing'
                    WHEN contract_status = 2 THEN 'Approved'
                    WHEN contract_status = 3 THEN 'Rejected'
                    WHEN contract_status = 4 THEN 'Approval Pending'
                    WHEN contract_status = 5 THEN 'Approval on Hold'
                    WHEN contract_status = 6 THEN 'Partially Signed'
                    WHEN contract_status = 7 THEN 'Fully Signed'
                    WHEN contract_status = 8 THEN 'Expired'
                    WHEN contract_status = 9 THEN 'Terminated'
                END LIKE ?
            ", [$like])
                ->orWhereRaw("
                CASE
                    WHEN indirect_status = 1 THEN 'indirect'
                END LIKE ?
            ", [$like])
                ->orWhereRaw("
                CASE
                    WHEN renew_reject_status = 1 THEN 'Rejected Renewal'
                    WHEN parent_contract_id > 0 THEN 'Renewal'
                    ELSE 'New'
                END LIKE ?
            ", [$like])
                ->orWhereRaw("
                CASE
                    WHEN is_agreement_added = 0 THEN 'Not Added'
                    WHEN is_agreement_added = 1 THEN 'Agreement Added'
                END LIKE ?
            ", [$like])

                ->orWhereRaw("CAST(contracts.id AS CHAR) LIKE ?", [$like]);
        });
    }

    public function allwithUnits()
    {
        return Contract::with([
            'contract_unit.contractUnitDetails' => function ($q) {
                $q->where('is_vacant', 0)
                    ->orWhereHas('contractSubUnitDetails', function ($subQ) {
                        $subQ->where('is_vacant', 0);
                    })
                    ->with(['contractSubUnitDetails' => function ($subQ) {
                        $subQ->where('is_vacant', 0);
                    }]);
            },
            'contract_detail',
            'contract_payment_receivables',
            'contract_rentals',
            'contract_type'
        ])
            ->withCount('contract_payment_receivables')
            ->withSum('contract_payment_receivables', 'receivable_amount')
            ->whereIn('contract_status', [1, 7, 2])
            // ->where('is_vendor_contract_uploaded', 1)
            ->where(function ($q) {
                $q->where('is_vendor_contract_uploaded', 1)
                ->orWhere('is_rdc', 1);
            })
            ->where('is_agreement_added', 0)
            ->get();
    }
    public function fullContracts($contractId = null)
    {
        return Contract::with([
            'contract_unit.contractUnitDetails.contractSubunitDetails',
            'contract_detail',
            'contract_payment_receivables',
            'contract_rentals'
        ])
            ->withCount('contract_payment_receivables')
            ->withSum('contract_payment_receivables', 'receivable_amount')
            ->whereIn('contract_status', [1, 2, 7])
            ->where('is_vendor_contract_uploaded', 1)
            // ->where('is_agreement_added', 0)
            ->when($contractId, fn($q) => $q->where('contracts.id', $contractId))
            ->get();
    }

    public function getRenewalQuery(array $filters = []): Builder
    {
        $twoMonthsLater = Carbon::today()->addMonths(2)->format('Y-m-d');


        $query = Contract::query()
            ->select([
                'contracts.*',
                'contract_types.contract_type',
                'contract_details.end_date',
                'companies.company_name',
                'vendors.vendor_name'
            ])
            ->join('contract_details', 'contract_details.contract_id', '=', 'contracts.id')
            ->join('vendors', 'vendors.id', '=', 'contracts.vendor_id')
            ->join('companies', 'companies.id', '=', 'contracts.company_id')
            ->join('contract_types', 'contract_types.id', '=', 'contracts.contract_type_id')
            ->leftJoin('contract_units', 'contract_units.contract_id', '=', 'contracts.id')
            ->leftJoin('contract_rentals', 'contract_rentals.contract_id', '=', 'contracts.id')
            ->where('contract_renewal_status', '!=', '1')
            ->where('renew_reject_status', '=', '0')
            // ->where('contract_status', '>=', '7')
            ->where(function ($q) {
                $q->where(function ($sub) {
                    $sub->where('contracts.contract_status', '>=', 7);
                })
                ->orWhere(function ($sub) {
                    $sub->where('contracts.contract_status', 2)
                        ->where('contracts.is_vendor_contract_uploaded', 1);
                });
            })
            ->whereNotIn('contract_status', [9, 10])

            ->whereHas('contract_detail', function ($q) use ($twoMonthsLater) {
                $q->where('end_date', '<=', $twoMonthsLater);
            });

        // dd($filters);

        if (!empty($filters['search'])) {

            $search = trim($filters['search']);
            $searchLike = str_replace('-', '%', $search);
            $query->where(function ($qu) use ($filters) {
                $qu->where('project_code', 'like', '%' . $filters['search'] . '%')
                    ->orWhere('project_number', 'like', '%' . $filters['search'] . '%')

                    ->orWhereHas('company', function ($q) use ($filters) {
                        $q->where('company_name', 'like', '%' . $filters['search'] . '%');
                    })
                    // ->orWhereHas('indirectCompany', function ($q) use ($filters) {
                    //     $q->where('company_name', 'like', '%' . $filters['search'] . '%');
                    // })
                    ->orWhereHas('vendor', function ($q) use ($filters) {
                        $q->where('vendor_name', 'like', '%' . $filters['search'] . '%');
                    })
                    ->orWhereHas('contract_type', function ($q) use ($filters) {
                        $q->where('contract_type', 'like', '%' . $filters['search'] . '%')
                            ->orWhere('shortcode', 'like', '%' . $filters['search'] . '%');
                    })
                    // ->orWhereHas('contract_detail', function ($q) use ($filters, $searchLike) {
                    //     $q->where('start_date', 'like', "%{$searchLike}%")
                    //         ->orWhere('end_date', 'like', "%{$searchLike}%");
                    // })
                    ->orWhereHas('contract_unit', function ($q) use ($filters) {
                        $q->whereRaw("
                    CASE
                        WHEN business_type = 1 THEN 'B2B'
                        WHEN business_type = 2 THEN 'B2C'
                    END LIKE ?
                ", ['%' . $filters['search'] . '%']);
                    })
                    ->orWhereHas('contract_rentals', function ($q) use ($filters) {
                        $q->where('roi_perc', 'like', '%' . $filters['search'] . '%')
                            ->orWhere('expected_profit', 'like', '%' . $filters['search'] . '%');
                    })
                    ->orWhereHas('locality', function ($q) use ($filters) {
                        $q->where('locality_name', 'like', '%' . $filters['search'] . '%');
                    })
                    ->orWhereHas('property', function ($q) use ($filters) {
                        $q->where('property_name', 'like', '%' . $filters['search'] . '%');
                    })
                    // ->orWhereRaw("
                    //     CASE
                    //         WHEN contract_status = 0 THEN 'Pending'
                    //         WHEN contract_status = 1 THEN 'Processing'
                    //         WHEN contract_status = 2 THEN 'Approved'
                    //         WHEN contract_status = 3 THEN 'Rejected'
                    //         WHEN contract_status = 4 THEN 'Approval Pending'
                    //         WHEN contract_status = 5 THEN 'Approval on Hold'
                    //         WHEN contract_status = 6 THEN 'Partially Signed'
                    //         WHEN contract_status = 7 THEN 'Fully Signed'
                    //         WHEN contract_status = 8 THEN 'Expired'
                    //         WHEN contract_status = 9 THEN 'Terminated'
                    //     END LIKE ?
                    // ", ['%' . $filters['search'] . '%'])
                    // ->orWhereRaw("
                    //     CASE
                    //         WHEN indirect_status = 1 THEN 'indirect'

                    //     END LIKE ?
                    // ", ['%' . $filters['search'] . '%'])
                    // ->orWhereRaw("
                    //     CASE
                    //         WHEN parent_contract_id IS NOT NULL THEN 'Renewal'
                    //         ELSE 'New'
                    //     END LIKE ?
                    // ", ['%' . $filters['search'] . '%'])
                    ->orWhereRaw("CONCAT('P-', project_number) LIKE ?", ['%' . $filters['search'] . '%'])
                    ->orWhereRaw("CAST(contracts.id AS CHAR) LIKE ?", ['%' . $filters['search'] . '%']);
            });
        }


        if (!empty($filters['company_id'])) {
            $query->Where('contracts.company_id', $filters['company_id']);
        }
        if (!empty($filters['contract_id'])) {
            $query->where(
                'contracts.id',
                $filters['contract_id']
            );
        }


        if (!empty($filters['start_date'])) {
            $startDate = Carbon::createFromFormat(
                'd-m-Y',
                $filters['start_date']
            )->format('Y-m-d');

            $query->whereDate(
                'contract_details.end_date',
                '>=',
                $startDate
            );
        }

        if (!empty($filters['end_date'])) {
            $endDate = Carbon::createFromFormat(
                'd-m-Y',
                $filters['end_date']
            )->format('Y-m-d');

            $query->whereDate(
                'contract_details.end_date',
                '<=',
                $endDate
            );
        }

        // dd($query->tosql());

        return $query;
    }

    public function updateRejectRenew($contract_id, $data)
    {
        DB::enableQueryLog();

        $contract = $this->find($contract_id);
        $contract->update($data);

        return $contract;
    }

    public function getAllRelatedContracts($contract_id, $visited = [])
    {
        // Prevent infinite recursion by tracking visited IDs
        if (in_array($contract_id, $visited)) {
            return collect();
        }

        $visited[] = $contract_id;

        $contract = $this->find($contract_id);
        if (!$contract) {

            return collect();
        }

        $renewals = collect();

        // Load relations only once
        $contract->loadMissing([
            'contract_detail',
            'contract_rentals',
        ]);

        if ($contract->parent_contract_id != NULL || $contract->contract_renewal_status != '0') {
            // Add current contract
            $renewals->push($contract);
        }

        // Recursively include parent
        if ($contract->parent) {
            $renewals = $renewals->merge(
                $this->getAllRelatedContracts($contract->parent->id, $visited)
            );
        }

        // Recursively include children
        foreach ($contract->children as $child) {
            $renewals = $renewals->merge(
                $this->getAllRelatedContracts($child->id, $visited)
            );
        }

        return $renewals->unique('id')->values();
    }

    public function terminate(array $data)
    {
        $contractId = $data['contract_id'];
        $data = [
            'contract_status'           => 9,
            'terminated_date'   => $data['terminated_date'],
            'terminated_reason' => $data['terminated_reason'],
            'terminated_by' => $data['user_id'],
            'balance_amount'   => $data['balance_amount'],
            'balance_received' => $data['balance_received'] ?? 0,
            'updated_at'       => now()
        ];


        $contract = $this->find($contractId);
        $contract->update($data);
        return $contract;
    }
    public function allNotIndirect()
    {
        return Contract::where('is_indirect_contract', 0)->get();
    }
    public function getindirect($id)
    {
        $contract = $this->find($id);
        $indirect = Contract::find($contract->indirect_contract_id);
        return $indirect;
    }
}
