<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class InvestorBankMasterSeeder extends Seeder
{
    public function run(): void
    {
        $banks = [
            // 1 = Local banks
            1 => [
                ['name' => 'Abu Dhabi Commercial Bank', 'arabic' => 'بنك أبوظبي التجاري'],
                ['name' => 'Abu Dhabi Islamic Bank', 'arabic' => 'بنك أبوظبي الإسلامي'],
                ['name' => 'Arab Bank', 'arabic' => 'البنك العربي'],
                ['name' => 'Citibank', 'arabic' => 'سيتي بنك'],
                ['name' => 'Dubai Islamic Bank', 'arabic' => 'بنك دبي الإسلامي'],
                ['name' => 'Emirates Islamic Bank', 'arabic' => 'بنك الإمارات الإسلامي'],
                ['name' => 'Emirates NBD Bank', 'arabic' => 'بنك الإمارات دبي الوطني'],
                ['name' => 'First Abu Dhabi Bank', 'arabic' => 'بنك أبوظبي الأول'],
                ['name' => 'Mashreqbank', 'arabic' => 'بنك المشرق'],
                ['name' => 'National Bank of Ras Al-Khaimah', 'arabic' => 'بنك رأس الخيمة الوطني'],
                ['name' => 'Sharjah Islamic Bank', 'arabic' => 'بنك الشارقة الإسلامي'],
                ['name' => 'Wio Bank', 'arabic' => 'بنك ويو'],
                ['name' => 'National Bank of Abu Dhabi', 'arabic' => 'بنك أبوظبي الوطني'],
                ['name' => 'HSBC Bank', 'arabic' => 'بنك إتش إس بي سي'],
            ],

            // 2 = International banks
            2 => [
                ['name' => 'Arab Bank', 'arabic' => 'البنك العربي'],
                ['name' => 'Arab Jordan Investment Bank', 'arabic' => 'بنك الاستثمار العربي الأردني'],
                ['name' => 'Bank Albilad', 'arabic' => 'بنك البلاد'],
                ['name' => 'Bank Muscat', 'arabic' => 'بنك مسقط'],
                ['name' => 'Bank Of Jordan', 'arabic' => 'بنك الأردن'],
                ['name' => 'Housing Bank', 'arabic' => 'بنك الإسكان'],
                ['name' => 'Housing Bank for Trade and Finance', 'arabic' => 'بنك الإسكان للتجارة والتمويل'],
                ['name' => 'Islamic International Arab Bank', 'arabic' => 'البنك العربي الإسلامي الدولي'],
                ['name' => 'Jordan Ahli Bank', 'arabic' => 'البنك الأهلي الأردني'],
                ['name' => 'Safwa Islamic Bank', 'arabic' => 'بنك صفوة الإسلامي'],
                ['name' => 'COMMERCIAL BANK OF QATAR', 'arabic' => 'البنك التجاري القطري'],
                ['name' => 'Qatar National Bank', 'arabic' => 'بنك قطر الوطني'],
                ['name' => 'Sohar International Bank', 'arabic' => 'بنك صحار الدولي'],
            ],
        ];

        $now = now();

        foreach ($banks as $region => $list) {
            foreach ($list as $bank) {
                DB::table('investor_bank_masters')->updateOrInsert(
                    [
                        'banking_region'     => $region,
                        'investor_bank_name' => $bank['name'],
                    ],
                    [
                        'investor_bank_name_arabic' => $bank['arabic'],
                        'status'                    => 1,
                        'deleted_at'                => null,
                        'created_at'                => $now,
                        'updated_at'                => $now,
                    ]
                );
            }
        }
    }
}
