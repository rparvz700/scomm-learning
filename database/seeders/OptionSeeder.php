<?php

namespace Database\Seeders;

use App\Support\Options;
use Illuminate\Database\Seeder;

/** Default site settings. Existing values are never overwritten, so re-running is safe. */
class OptionSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'site_name' => 'SComm Learning',
            'site_title' => 'SComm Learning',
            'default_timezone' => 'Asia/Dhaka',
            'date_format' => 'd/m/Y',
            'date_format_custom' => 'd/m/Y',
            'time_format' => 'H:i',
            'time_format_custom' => 'H:i',
            'allowed_file_types' => 'jpeg,png,jpg,pdf,zip,doc,docx,xls,xlsx,ppt,pptx,mp4',
            'copyright_text' => '[copyright_sign] [year] [site_name], All rights reserved.',
            'lms_settings' => ['enable_discussion' => '1'],
        ];

        foreach ($defaults as $key => $value) {
            if (Options::get($key) === null) {
                Options::set($key, $value);
            }
        }
    }
}
