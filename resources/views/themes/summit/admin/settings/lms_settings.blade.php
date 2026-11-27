@extends('themes.summit.layouts.app')
@section('title', __('ui.admin.lms_settings'))
@section('content')
<div class="container-page max-w-3xl space-y-4 py-6">
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.nav.admin') }}</h1>
    @include('themes.summit.admin._nav')
    <x-ui.card><form method="POST" action="{{ route('save_settings') }}" class="space-y-4">@csrf
        <input type="hidden" name="lms_settings[__present]" value="1">
        <x-ui.switch name="lms_settings[enable_discussion]" :checked="(bool) get_option('lms_settings.enable_discussion')" :label="__('ui.admin.enable_discussion')" />
        <x-ui.switch name="lms_settings[instructor_can_publish_course]" :checked="(bool) get_option('lms_settings.instructor_can_publish_course')" :label="__('ui.admin.instructors_publish')" />
        <fieldset class="space-y-3 border-t border-line pt-4">
            <legend class="text-lg font-bold text-heading">{{ __('ui.squiz.name') }}</legend>
            <p class="text-sm text-muted">{{ __('ui.squiz.settings_hint') }}</p>
            <x-ui.switch name="lms_settings[squiz_enabled]" :checked="(bool) get_option('lms_settings.squiz_enabled')" :label="__('ui.squiz.enable')" />
            <x-ui.field name="lms_settings.squiz_url" :label="__('ui.squiz.url')"><x-ui.input type="url" name="lms_settings[squiz_url]" :value="get_option('lms_settings.squiz_url')" placeholder="https://" /></x-ui.field>
            <div class="grid gap-3 sm:grid-cols-2">
                <x-ui.field name="lms_settings.squiz_label" :label="__('ui.squiz.label_en')"><x-ui.input name="lms_settings[squiz_label]" :value="get_option('lms_settings.squiz_label')" maxlength="60" /></x-ui.field>
                <x-ui.field name="lms_settings.squiz_label_bn" :label="__('ui.squiz.label_bn')"><x-ui.input name="lms_settings[squiz_label_bn]" :value="get_option('lms_settings.squiz_label_bn')" maxlength="60" /></x-ui.field>
                <x-ui.field name="lms_settings.squiz_text" :label="__('ui.squiz.text_en')"><x-ui.input name="lms_settings[squiz_text]" :value="get_option('lms_settings.squiz_text')" maxlength="160" /></x-ui.field>
                <x-ui.field name="lms_settings.squiz_text_bn" :label="__('ui.squiz.text_bn')"><x-ui.input name="lms_settings[squiz_text_bn]" :value="get_option('lms_settings.squiz_text_bn')" maxlength="160" /></x-ui.field>
            </div>
        </fieldset>
        <fieldset class="space-y-3 border-t border-line pt-4">
            <legend class="text-lg font-bold text-heading">{{ __('ui.nudge.settings') }}</legend>
            <x-ui.switch name="lms_settings[nudge_pending_off]" :checked="! get_option('lms_settings.nudge_pending_off')" :label="__('ui.nudge.setting_pending')" />
            <x-ui.switch name="lms_settings[nudge_checkin_off]" :checked="! get_option('lms_settings.nudge_checkin_off')" :label="__('ui.nudge.setting_checkin')" />
        </fieldset>
        <x-ui.button type="submit">{{ __('ui.common.save') }}</x-ui.button>
    </form></x-ui.card>
</div>
@endsection
