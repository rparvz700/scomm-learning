<?php

namespace App\Http\Controllers;

use App\Support\Options;
use Illuminate\Http\Request;

/** Site wide settings (stored as options). Admin only - see routes. */
class SettingsController extends Controller
{
    /** Option keys the settings forms may write. Anything else in the request is ignored. */
    private const WRITABLE = [
        'site_name', 'site_url', 'site_title', 'email_address', 'default_timezone',
        'date_format', 'date_format_custom', 'time_format', 'time_format_custom',
        'logo_settings', 'site_logo', 'allowed_file_types', 'enable_rtl', 'copyright_text',
        'privacy_policy_page', 'terms_of_use_page', 'about_us_page',
        'cookie_alert', 'lms_settings',
    ];

    public function GeneralSettings()
    {
        return admin_view('settings.general_settings', ['title' => trans('admin.general_settings')]);
    }

    public function LMSSettings()
    {
        return admin_view('settings.lms_settings', ['title' => trans('admin.lms_settings')]);
    }

    public function update(Request $request)
    {
        $request->validate([
            'site_name' => ['nullable', 'string', 'max:191'],
            'site_title' => ['nullable', 'string', 'max:191'],
            'email_address' => ['nullable', 'email', 'max:191'],
            'default_timezone' => ['nullable', 'timezone:all'],
            'allowed_file_types' => ['nullable', 'regex:/^[a-zA-Z0-9,\s]+$/'],
            'date_format' => ['nullable', 'string', 'max:30'],
            'time_format' => ['nullable', 'string', 'max:30'],
            'lms_settings.squiz_url' => ['nullable', 'url:http,https', 'max:255'],
            'lms_settings.squiz_label' => ['nullable', 'string', 'max:60'],
            'lms_settings.squiz_label_bn' => ['nullable', 'string', 'max:60'],
            'lms_settings.squiz_text' => ['nullable', 'string', 'max:160'],
            'lms_settings.squiz_text_bn' => ['nullable', 'string', 'max:160'],
        ]);

        foreach ($request->only(self::WRITABLE) as $key => $value) {
            Options::set($key, $value);
        }

        if ($request->ajax()) {
            return ['success' => 1, 'msg' => __a('settings_saved_msg')];
        }

        return redirect()->back()->with('success', __a('settings_saved_msg'));
    }
}
