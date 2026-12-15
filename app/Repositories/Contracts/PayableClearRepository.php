<?php

namespace App\Repositories\Contracts;

use App\Models\ContractPayableClear;
use App\Models\ContractPaymentDetail;
use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class PayableClearRepository
{
    public function all()
    {
        return ContractPayableClear::all();
    }

    public function find($id)
    {
        return ContractPayableClear::findOrFail($id);
    }

    public function getByCondition($contractPaymentDet)
    {
        return ContractPayableClear::where($contractPaymentDet)->first();
    }

    public function create($data)
    {
        return ContractPayableClear::create($data);
    }

    public function createMany(array $dataArray)
    {
        $detId = [];
        foreach ($dataArray as $data) {
            // dd($data);
            $detId[] = ContractPayableClear::create($data);
        }
        return  $detId;
    }

    public function updateMany(array $data)
    {
        $detId = [];
        foreach ($data as $key => $value) {
            $paymentdet = $this->find($key);
            $paymentdet->update($value);

            $detId[] = $key;
        }
        return  $detId;
    }

    public function delete($id)
    {
        $pDet = $this->find($id);
        $pDet->deleted_by = auth()->user()->id;
        $pDet->save();
        return $pDet->delete();
    }

    public function getPayables(array $filters = []): Builder
    {
        $twoWeeksLater = now()->addDays(14)->toDateString();
        $userId = auth()->id();

        // Get company IDs where user has finance.payable permission
        $permittedCompanyIds = getUserPermittedCompanyIds($userId, 'finance.payable_cheque_clearing');
        // dd($permittedCompanyIds);

        $query = ContractPaymentDetail::query()
            ->withSum(
                ['payables as paid_total' => fn($q) => $q->where('returned_status', 0)],
                'paid_amount'
            )
            ->with([
                'contract',
                'contract.vendor',
                'contract.property',
                'contract.company',
                'contract.contract_type',
                'payment_mode',
                'bank',
                'payables'
            ]);

        $query->whereHas('contract', function ($q) use ($permittedCompanyIds) {
            $q->where('contract_status', '>=', 2)
                ->whereIn('company_id', $permittedCompanyIds);
        })
            ->where('paid_status', '!=', 1)
            ->where('terminate_status', 0);


        $todate = '';
        $fromDate = '';
        if (empty($filters['filter']) || empty($filters['filter']['date_to'])) {
            $todate = $twoWeeksLater;
        }



        if (!empty($filters['filter'])) {
            $filter = $filters['filter'];

            // Vendor filter
            if ($filter['vendor_id']) {
                $query->whereHas('contract', function ($q) use ($filter) {
                    $q->where('vendor_id', $filter['vendor_id']);
                });
            }

            // property filter
            if ($filter['property_id']) {
                $query->whereHas('contract', function ($q) use ($filter) {
                    $q->where('property_id', $filter['property_id']);
                });
            }

            // payment mode filter
            if ($filter['payment_mode']) {
                $query->whereHas('payment_mode', function ($q) use ($filter) {
                    $q->where('payment_mode_id', $filter['payment_mode']);
                });
            }

            // // Date range
            // if ($filters['date_from'] || $filters['date_to']) {
            //     $query->whereBetween('contract_payment_details.payment_date', [
            //         $filters['date_from'],
            //         $filters['date_to']
            //     ]);
            // }

            if (!empty($filter['date_from'])) {
                $fromDate =  $filter['date_from'];
            }

            if (!empty($filter['date_to'])) {
                $todate = $filter['date_to'];
            }

            // company filter
            if ($filter['company_id']) {
                $query->whereHas('contract', function ($q) use ($filter) {
                    $q->where('company_id', $filter['company_id']);
                });
            }

            // company filter
            if ($filter['contract_company_id']) {
                $query->whereHas('contract', function ($q) use ($filter) {
                    $q->where('company_id', $filter['contract_company_id']);
                });
            }

            // project filter
            if ($filter['contract_id']) {
                $query->where('contract_id', $filter['contract_id']);
            }

            // // Date filter
            // if (!empty($filters['date_from']) && !empty($filters['date_to'])) {
            //     $query->whereBetween('paid_date', [
            //         Carbon::createFromFormat('d-m-Y', $filters['date_from'])->format('Y-m-d'),
            //         Carbon::createFromFormat('d-m-Y', $filters['date_to'])->format('Y-m-d'),
            //     ]);
            // }
        }

        if ($fromDate) {
            $query->whereBetween('payment_date', [
                $fromDate,
                $todate
            ]);
        } else {
            $query->where(
                'payment_date',
                '<=',
                $todate
            );
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $searchLike = str_replace('-', '%', $search);

            $query->where(function ($q) use ($search, $searchLike) {
                $q->whereRaw('payment_date LIKE ?', ["%{$searchLike}%"])
                    ->orWhereRaw("CAST(payment_amount AS CHAR) LIKE ?", ["%{$search}%"])


                    ->orWhereHas('contract', function ($q) use ($search) {
                        $q->orwhere('project_code', 'like', '%' . $search . '%')
                            ->orWhere('project_number', 'like', '%' . $search . '%');
                    })

                    ->orWhereHas('contract.company', function ($q) use ($search) {
                        $q->where('company_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('contract.contract_type', function ($q) use ($search) {
                        $q->where('contract_type', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('contract.property', function ($q) use ($search) {
                        $q->where('property_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('contract.vendor', function ($q) use ($search) {
                        $q->where('vendor_name', 'like', '%' . $search . '%');
                    })
                    ->orWhereHas('payment_mode', function ($q) use ($search) {
                        $q->where('payment_mode_name', 'like', '%' . $search . '%');
                    });
            });
        }


        // if (!empty($filters['company_id'])) {
        //     $query->Where('contracts.company_id', $filters['company_id']);
        // }


        // dd(
        //     DB::connection()->getDatabaseName(),
        //     DB::connection()->getConfig('host'),
        //     $query->getModel()->getConnectionName(), // in case ContractPaymentDetail uses a non-default connection
        //     $query->toRawSql(),
        //     $query->count()
        // );

        return $query;
    }

    public function getClearedData(array $filters = []): Builder
    {
        $fromDate = now()->startOfMonth()->toDateString();
        $todate = now()->toDateString();

        $permittedCompanyIds = getUserPermittedCompanyIds(auth()->id(), 'finance.payable_cheque_clearing');

        $query = ContractPayableClear::query()
            ->with([
                'contractPaymentDetail',
                'contract',
                'contract.vendor',
                'contract.property',
                'contract.company',
                'contract.contract_type',
                'paidMode',
                'paidBank'
            ]);

        $query->whereHas('contract.company', function ($q) use ($permittedCompanyIds) {
            $q->whereIn('company_id', $permittedCompanyIds);
        });


        if (!empty($filters['filter'])) {
            $filter = $filters['filter'];


            if (!empty($filter['date_from'])) {
                $fromDate = $filter['date_from'];
            }

            if (!empty($filter['date_to'])) {
                $todate = $filter['date_to'];
            }
        }

        $query->whereBetween('contract_payable_clears.paid_date', [
            $fromDate,
            $todate
        ]);

        // $query2 = DB::query()->fromSub($query, 'x');
        // dump(!empty($filters['search']));
        if (!empty($filters['search'])) {

            $search = trim($filters['search']);
            $searchLike = str_replace('-', '%', $search);

            $query->where(function ($q) use ($search, $searchLike) {
                // $q->orWhere('company_name', 'LIKE', "%{$search}%")
                //     ->orWhere('contract_type', 'LIKE', "%{$search}%")
                //     ->orWhereRaw("CAST(paid_amount AS CHAR) LIKE ?", ["%{$search}%"])
                //     ->orWhereRaw("CAST(pending_amount AS CHAR) LIKE ?", ["%{$search}%"])
                //     ->orWhere('project_code', 'LIKE', "%{$search}%")
                //     ->orWhere('project_number', 'LIKE', "%{$search}%")
                //     ->orWhere('property_name', 'LIKE', "%{$search}%")
                //     ->orWhere('vendor_name', 'LIKE', "%{$search}%")
                //     ->orWhere('payment_mode_name', 'LIKE', "%{$search}%")
                //     ->orWhereRaw('payment_date LIKE ?', ["%{$searchLike}%"])
                //     ->orWhereRaw('paid_date LIKE ?', ["%{$searchLike}%"])
                //     ->orWhereRaw('CAST(id AS CHAR) LIKE ?', ["%{$search}%"])
                //     ->orWhereRaw("CONCAT(
                //                     ROW_NUMBER() OVER (PARTITION BY contract_id ORDER BY id),
                //                     '/',
                //                     COUNT(*) OVER (PARTITION BY contract_id)
                //                 ) LIKE ?", ["%{$search}%"]);

                $q->whereHas('contractPaymentDetail', function ($q) use ($search) {
                    $q->where('payment_date', 'like', "%{$search}%");
                    // dump('hiii');
                })
                    ->orWhereHas('contract', function ($q) use ($search) {
                        $q->where('project_number', 'like', "%{$search}%")
                            ->orWhere('project_code', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('contract.company', function ($q) use ($search) {
                        $q->where('company_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('contract.vendor', function ($q) use ($search) {
                        $q->where('vendor_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('contract.contract_type', function ($q) use ($search) {
                        $q->where('contract_type', 'like', "%{$search}%");
                    })
                    ->orWhereHas('contract.locality', function ($q) use ($search) {
                        $q->where('locality_name',  'like', "%{$search}%");
                    })
                    ->orWhereHas('contract.property', function ($q) use ($search) {
                        $q->where('property_name',  'like', "%{$search}%");
                    })
                    ->orWhereHas('paidMode', function ($q) use ($search) {
                        $q->where('payment_mode_name',  'like', "%{$search}%");
                    })
                    ->orWhereRaw('paid_date LIKE ?', ["%{$searchLike}%"])
                    ->orWhereRaw("CAST(paid_amount AS CHAR) LIKE ?", ["%{$search}%"])
                    ->orWhereRaw("CAST(pending_amount AS CHAR) LIKE ?", ["%{$search}%"]);
            });
        }


        // if (!empty($filters['company_id'])) {
        //     $query->Where('contracts.company_id', $filters['company_id']);
        // }
        // dd($query);
        // dd($query->toSql(), $query->getBindings());
        return $query;
    }
    public function getDiscountedData(array $filters = []): Builder
    {
        $permittedCompanyIds = getUserPermittedCompanyIds(auth()->id(), 'finance.payable_cheque_clearing');

        $query = ContractPayableClear::query()
            ->with([
                'contractPaymentDetail',
                'contract',
                'contract.vendor',
                'contract.property',
                'contract.company',
                'contract.contract_type',
                'paidBy',
            ])
            ->where('is_discount', 1)
            ->where(fn($q) => $q->whereNull('returned_status')->orWhere('returned_status', 0))
            ->whereHas('contract', fn($q) => $q->whereIn('company_id', $permittedCompanyIds));

        $filter = $filters['filter'] ?? [];
        if (!empty($filter['company_id'])) {
            $query->whereHas('contract', fn($q) => $q->where('company_id', $filter['company_id']));
        }
        if (!empty($filter['date_from'])) {
            $query->whereDate('contract_payable_clears.paid_date', '>=', $filter['date_from']);
        }
        if (!empty($filter['date_to'])) {
            $query->whereDate('contract_payable_clears.paid_date', '<=', $filter['date_to']);
        }

        if (!empty($filters['search'])) {
            $search = trim($filters['search']);

            $query->where(function ($q) use ($search) {
                $q->whereHas('contract', fn($q) => $q->where('project_number', 'like', "%{$search}%")
                    ->orWhere('project_code', 'like', "%{$search}%"))
                    ->orWhereHas('contract.company', fn($q) => $q->where('company_name', 'like', "%{$search}%"))
                    ->orWhereHas('contract.vendor', fn($q) => $q->where('vendor_name', 'like', "%{$search}%"))
                    ->orWhereHas('contract.property', fn($q) => $q->where('property_name', 'like', "%{$search}%"))
                    ->orWhere('payment_remarks', 'like', "%{$search}%")
                    ->orWhereRaw('CAST(paid_amount AS CHAR) LIKE ?', ["%{$search}%"]);
            });
        }

        return $query->orderByDesc('contract_payable_clears.id');
    }
}
