<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('investor_banks')
            ->get(['id', 'banking_region', 'investor_bank_name', 'investor_bank_name_arabic']);

        foreach ($rows as $row) {
            $name = trim((string) $row->investor_bank_name);

            // skip empty values and rows already converted
            if ($name === '' || ctype_digit($name)) {
                continue;
            }

            $master = DB::table('investor_bank_masters')
                ->whereRaw('LOWER(investor_bank_name) = ?', [mb_strtolower($name)])
                ->where('banking_region', $row->banking_region)
                ->first();

            // bank not in the master list yet: create it so no data is lost
            $masterId = $master
                ? $master->id
                : DB::table('investor_bank_masters')->insertGetId([
                    'banking_region'            => $row->banking_region,
                    'investor_bank_name'        => $name,
                    'investor_bank_name_arabic' => $row->investor_bank_name_arabic ?: $name,
                    'status'                    => 1,
                    'created_at'                => now(),
                    'updated_at'                => now(),
                ]);

            DB::table('investor_banks')
                ->where('id', $row->id)
                ->update(['investor_bank_name' => (string) $masterId]);
        }
    }

    public function down(): void
    {
        $rows = DB::table('investor_banks')->get(['id', 'investor_bank_name']);

        foreach ($rows as $row) {
            if (!ctype_digit((string) $row->investor_bank_name)) {
                continue;
            }

            $master = DB::table('investor_bank_masters')->where('id', $row->investor_bank_name)->first();

            if ($master) {
                DB::table('investor_banks')->where('id', $row->id)
                    ->update(['investor_bank_name' => $master->investor_bank_name]);
            }
        }
    }
};
