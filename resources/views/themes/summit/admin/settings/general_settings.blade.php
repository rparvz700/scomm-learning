@extends('themes.summit.layouts.app')
@section('title', __('ui.admin.settings'))
@section('content')
<div class="container-page max-w-3xl space-y-4 py-6">
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.nav.admin') }}</h1>
    @include('themes.summit.admin._nav')
    <x-ui.card><form method="POST" action="{{ route('save_settings') }}" class="grid gap-4 sm:grid-cols-2">@csrf
        <x-ui.field name="site_name" :label="__('ui.admin.site_name')"><x-ui.input name="site_name" :value="old('site_name', get_option('site_name'))" maxlength="191" /></x-ui.field>
        <x-ui.field name="site_title" :label="__('ui.admin.site_title')"><x-ui.input name="site_title" :value="old('site_title', get_option('site_title'))" maxlength="191" /></x-ui.field>
        <x-ui.field name="email_address" :label="__('ui.admin.site_email')"><x-ui.input name="email_address" type="email" :value="old('email_address', get_option('email_address'))" /></x-ui.field>
        <x-ui.field name="default_timezone" :label="__('ui.admin.timezone')"><x-ui.select name="default_timezone">@foreach(timezone_identifiers_list() as $tz)<option value="{{ $tz }}" @selected(old('default_timezone', get_option('default_timezone', config('app.timezone'))) === $tz)>{{ $tz }}</option>@endforeach</x-ui.select></x-ui.field>
        <x-ui.field name="date_format" :label="__('ui.admin.date_format')"><x-ui.input name="date_format" :value="old('date_format', get_option('date_format', 'F j, Y'))" /></x-ui.field>
        <x-ui.field name="time_format" :label="__('ui.admin.time_format')"><x-ui.input name="time_format" :value="old('time_format', get_option('time_format', 'g:i a'))" /></x-ui.field>
        <x-ui.field name="allowed_file_types" :label="__('ui.admin.file_types')" :hint="__('ui.admin.file_types_hint')" class="sm:col-span-2"><x-ui.input name="allowed_file_types" :value="old('allowed_file_types', get_option('allowed_file_types'))" /></x-ui.field>
        <x-ui.field name="copyright_text" :label="__('ui.admin.copyright')" class="sm:col-span-2"><x-ui.input name="copyright_text" :value="old('copyright_text', get_option('copyright_text'))" /></x-ui.field>
        <div class="sm:col-span-2"><x-ui.button type="submit">{{ __('ui.common.save') }}</x-ui.button></div>
    </form></x-ui.card>
</div>
@endsection
