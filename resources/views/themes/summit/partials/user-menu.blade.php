@php($user = auth()->user())
<x-ui.dropdown width="w-64">
    <x-slot:trigger>
        <button type="button" class="cursor-pointer rounded-full" aria-label="{{ __('ui.user.account') }}"><x-ui.avatar :name="$user->name" /></button>
    </x-slot:trigger>
    <div class="flex items-center gap-3 border-b border-line px-4 py-3">
        <x-ui.avatar :name="$user->name" size="lg" />
        <div class="min-w-0">
            <p class="truncate font-bold">{{ $user->name }}</p>
            <p class="truncate text-xs text-muted">{{ $user->email }}</p>
        </div>
    </div>
    <ul class="py-1 text-sm">
        <li><a href="{{ route('profile_settings') }}" class="block px-4 py-2 hover:bg-surface-2">{{ __('ui.user.profile') }}</a></li>
        <li><a href="{{ route('profile_reset_password') }}" class="block px-4 py-2 hover:bg-surface-2">{{ __('ui.user.change_password') }}</a></li>
        @if($user->reports()->exists())<li><a href="{{ route('learning.team') }}" class="block px-4 py-2 hover:bg-surface-2">{{ __('ui.learning.team_title') }}</a></li>@endif
        @if($user->can('reports.view') && ! in_array('lnd', \App\Support\Navigation::groups($user), true))<li><a href="{{ route('learning.compliance') }}" class="block px-4 py-2 hover:bg-surface-2">{{ __('ui.learning.compliance_title') }}</a></li>@endif
        <li class="border-t border-line">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="block w-full cursor-pointer px-4 py-2 text-start hover:bg-surface-2">{{ __('ui.user.sign_out') }}</button>
            </form>
        </li>
    </ul>
</x-ui.dropdown>
