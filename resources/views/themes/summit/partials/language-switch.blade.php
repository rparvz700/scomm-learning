{{-- Language switch. Two languages: one button shows the other language; more languages automatically become a menu. --}}
@php($locales = config('lms.locales'))
@php($current = app()->getLocale())
@if(count($locales) === 2)
    @php($other = collect($locales)->except($current)->keys()->first())
    <form method="POST" action="{{ route('preferences.locale') }}">
        @csrf
        <input type="hidden" name="locale" value="{{ $other }}">
        <button type="submit" lang="{{ $other }}" aria-label="{{ __('ui.language.switch_to', ['language' => $locales[$other]]) }}"
                class="cursor-pointer rounded-full border border-white/40 px-3 py-1 text-xs font-bold text-white hover:bg-white/15">{{ $locales[$other] }}</button>
    </form>
@else
    <x-ui.dropdown width="w-40">
        <x-slot:trigger>
            <button type="button" class="cursor-pointer rounded-full border border-white/40 px-3 py-1 text-xs font-bold text-white hover:bg-white/15" aria-label="{{ __('ui.language.label') }}">{{ $locales[$current] }}</button>
        </x-slot:trigger>
        <form method="POST" action="{{ route('preferences.locale') }}" class="py-1">
            @csrf
            @foreach($locales as $code => $name)
                <button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" class="block w-full cursor-pointer px-4 py-2 text-start text-sm hover:bg-surface-2 @if($code === $current) font-bold @endif">{{ $name }}</button>
            @endforeach
        </form>
    </x-ui.dropdown>
@endif
