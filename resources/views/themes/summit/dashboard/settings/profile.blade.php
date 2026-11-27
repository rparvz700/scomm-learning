@extends('themes.summit.layouts.app')
@section('title', __('ui.settings.title'))
@section('content')
<div class="container-page max-w-3xl space-y-6 py-6">
    <div class="flex flex-wrap items-center justify-between gap-3"><h1 class="text-3xl font-bold text-heading">{{ __('ui.settings.title') }}</h1>
        <x-ui.button :href="route('profile_reset_password')" variant="outline" size="sm" icon="key">{{ __('ui.user.change_password') }}</x-ui.button></div>
    <x-ui.card class="space-y-4">
        <p class="text-sm text-muted">{{ __('ui.settings.locked') }}: <strong>{{ $auth_user->email }}</strong> · {{ $auth_user->company_name }}</p>
        <form method="POST" action="{{ route('profile_settings') }}" class="grid gap-4 sm:grid-cols-2">@csrf
            <x-ui.field name="name" :label="__('ui.auth.name')" required><x-ui.input name="name" :value="old('name', $auth_user->name)" required /></x-ui.field>
            <x-ui.field name="job_title" :label="__('ui.settings.job_title')"><x-ui.input name="job_title" :value="old('job_title', $auth_user->job_title)" /></x-ui.field>
            <x-ui.field name="phone" :label="__('ui.settings.phone')"><x-ui.input name="phone" :value="old('phone', $auth_user->phone)" /></x-ui.field>
            <x-ui.field name="gender" :label="__('ui.settings.gender')"><x-ui.select name="gender"><option value="">—</option>@foreach(['male', 'female', 'other'] as $g)<option value="{{ $g }}" @selected(old('gender', $auth_user->gender) === $g)>{{ __('ui.settings.gender_'.$g) }}</option>@endforeach</x-ui.select></x-ui.field>
            <x-ui.field name="city" :label="__('ui.settings.city')"><x-ui.input name="city" :value="old('city', $auth_user->city)" /></x-ui.field>
            <x-ui.field name="date_of_birth" :label="__('ui.settings.dob')"><x-ui.input name="date_of_birth" type="date" :value="old('date_of_birth', $auth_user->date_of_birth?->format('Y-m-d'))" /></x-ui.field>
            <x-ui.field name="about_me" :label="__('ui.settings.about')" class="sm:col-span-2"><x-ui.textarea name="about_me" rows="4">{{ old('about_me', strip_tags((string) $auth_user->about_me)) }}</x-ui.textarea></x-ui.field>
            <label class="flex items-start gap-2 text-sm sm:col-span-2"><input type="checkbox" name="show_achievements" value="1" class="mt-1" @checked(old('show_achievements', $auth_user->show_achievements ?? true))><span><span class="font-bold text-ink">{{ __('ui.ov.show_achievements') }}</span><span class="block text-xs text-muted">{{ __('ui.ov.show_achievements_hint') }}</span></span></label>
            <label class="flex items-start gap-2 text-sm sm:col-span-2"><input type="checkbox" name="show_on_leaderboard" value="1" class="mt-1" @checked(old('show_on_leaderboard', $auth_user->show_on_leaderboard ?? false))><span><span class="font-bold text-ink">{{ __('ui.hm.profile_board') }}</span><span class="block text-xs text-muted">{{ __('ui.hm.profile_board_hint') }}</span></span></label>
            <label class="flex items-start gap-2 text-sm sm:col-span-2"><input type="checkbox" name="nudge_pending" value="1" class="mt-1" @checked(old('nudge_pending', ! $auth_user->get_option('nudge_pending_off')))><span><span class="font-bold text-ink">{{ __('ui.nudge.profile') }}</span><span class="block text-xs text-muted">{{ __('ui.nudge.profile_hint') }}</span></span></label>
            <label class="flex items-start gap-2 text-sm sm:col-span-2"><input type="checkbox" name="reduce_motion" value="1" class="mt-1" @checked(old('reduce_motion', (bool) $auth_user->get_option('reduce_motion')))><span><span class="font-bold text-ink">{{ __('ui.motion.reduce') }}</span><span class="block text-xs text-muted">{{ __('ui.motion.reduce_hint') }}</span></span></label>
            <div class="sm:col-span-2"><x-ui.button type="submit">{{ __('ui.common.save') }}</x-ui.button></div>
        </form>
    </x-ui.card>
</div>
@endsection
