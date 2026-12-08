<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

/** Global default settings (each college may override them from System Settings). */
class SettingsSeeder extends Seeder
{
    public const DEFAULTS = [
        'general' => [
            'app_title' => 'CampusSetuERP',
            'date_format' => 'd-m-Y',
            'currency_symbol' => '₹',
        ],
        'admission' => [
            'application_no_format' => 'APP/{CODE}/{YEAR}/{SEQ:5}',
            'admission_no_format' => '{CODE}/{YEAR}/{SEQ:4}',
            'student_id_format' => 'STU{CODE}{YY}{SEQ:5}',
            'online_admission_open' => '1',
            'admission_instructions' => 'Fill all details carefully. Upload clear scanned copies (PDF/JPG/PNG, max 5 MB each).',
        ],
        'receipt' => [
            'receipt_prefix' => 'RCPT',
            'receipt_footer' => 'This is a computer generated receipt. Fees once paid are not refundable except as per college rules.',
            'receipt_signatory' => 'Accountant',
        ],
        'library' => [
            'library_loan_days' => '14',
            'library_fine_per_day' => '2',
            'library_max_books' => '3',
        ],
        'exam' => [
            'atkt_max_subjects' => '2',
        ],
        'certificate' => [
            'certificate_signatory' => 'Principal',
        ],
    ];

    public function run(): void
    {
        foreach (self::DEFAULTS as $group => $items) {
            foreach ($items as $key => $value) {
                Setting::firstOrCreate(['college_id' => null, 'key' => $key], ['value' => $value, 'group' => $group]);
            }
        }
    }
}
