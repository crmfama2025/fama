<?php

namespace App\Http\Controllers;

use App\Exports\InvestorBankMasterExport;
use App\Models\InvestorBankMaster;
use App\Services\InvestorBankMasterService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class InvestorBankMasterController extends Controller
{
    public function __construct(protected InvestorBankMasterService $bankService) {}

    public function index()
    {
        $title = 'Investor Bank';

        return view('admin.master.investor-bank-master', compact('title'));
    }

    public function store(Request $request)
    {
        try {
            if ($request->id != 0) {
                $bank = $this->bankService->update($request->id, $request->all());

                return response()->json(['success' => true, 'data' => $bank, 'message' => 'Bank updated successfully'], 200);
            }

            $bank = $this->bankService->createOrRestore($request->all());

            return response()->json(['success' => true, 'data' => $bank, 'message' => 'Bank created successfully'], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first(),
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show(InvestorBankMaster $investor_bank_master)
    {
        return response()->json(['success' => true, 'data' => $investor_bank_master]);
    }

    public function destroy(InvestorBankMaster $investor_bank_master)
    {
        $this->bankService->delete($investor_bank_master->id);

        return response()->json(['success' => true, 'message' => 'Bank soft deleted']);
    }

    public function getBanks(Request $request)
    {
        if ($request->ajax()) {
            return $this->bankService->getDataTable([
                'search' => $request->search['value'] ?? null,
            ]);
        }
    }

    public function exportBanks(Request $request)
    {
        return Excel::download(new InvestorBankMasterExport(request('search')), 'investor-banks.xlsx');
    }

    public function importBank(Request $request)
    {
        $request->validate(['file' => 'required|file|mimes:xlsx,csv']);

        $result = $this->bankService->importExcel($request->file('file'), auth()->id());

        if ($result['inserted'] == 0 && $result['restored'] == 0) {
            return response()->json(['success' => false, 'message' => 'No new bank to import.']);
        }

        return response()->json([
            'success' => true,
            'message' => "{$result['inserted']} created, {$result['restored']} restored successfully.",
        ]);
    }
    public function byRegion(int $region)
    {
        return response()->json($this->bankService->getByRegion($region));
    }
}
