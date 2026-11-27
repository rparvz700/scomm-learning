@extends('themes.summit.layouts.app')
@section('title', $session->title)
@section('content')
<div class="container-page max-w-4xl space-y-6 py-6">
    @include('themes.summit.sessions._tabs', ['session' => $session, 'active' => 'participants'])

    <x-ui.card class="space-y-4">
        <div><h2 class="text-lg font-bold text-heading">{{ __('ui.sessions.add_people') }}</h2><p class="text-xs text-muted">{{ __('ui.sessions.add_people_hint') }}</p></div>
        <form method="post" action="{{ route('sessions.participants.preview', $session->id) }}" enctype="multipart/form-data" class="space-y-3">
            @csrf
            <x-ui.field :label="__('ui.sessions.emails')" name="emails"><textarea name="emails" id="emails" rows="4" class="block w-full rounded-sm border border-line bg-surface px-3 py-2 text-sm text-ink">{{ old('emails') }}</textarea></x-ui.field>
            <x-ui.field :label="__('ui.sessions.csv_file')" name="file"><input type="file" name="file" id="file" accept=".csv,.txt" class="block w-full text-sm"></x-ui.field>
            <x-ui.button type="submit" variant="outline" size="sm">{{ __('ui.sessions.check_matches') }}</x-ui.button>
        </form>

        @if($preview)
            <div class="space-y-2 rounded-md border border-line bg-surface-alt p-4 text-sm">
                <p class="font-bold text-success-text">{{ __('ui.sessions.will_add', ['count' => count($preview['new'])]) }}</p>
                @if($preview['already'])<p class="text-muted">{{ __('ui.sessions.already_in', ['count' => count($preview['already'])]) }}</p>@endif
                @if($preview['unknown'])
                    <p class="text-warning-text">{{ __('ui.sessions.unknown_n', ['count' => count($preview['unknown'])]) }}</p>
                    <p class="break-all text-xs text-muted">{{ implode(', ', array_slice($preview['unknown'], 0, 30)) }}@if(count($preview['unknown']) > 30) …@endif</p>
                @endif
                @if($preview['new'])
                    <form method="post" action="{{ route('sessions.participants.add', $session->id) }}">
                        @csrf
                        @foreach($preview['new'] as $userId)<input type="hidden" name="user_ids[]" value="{{ $userId }}">@endforeach
                        <x-ui.button type="submit" size="sm">{{ __('ui.sessions.add_n', ['count' => count($preview['new'])]) }}</x-ui.button>
                    </form>
                @endif
            </div>
        @endif
        {{ $roster->links() }}
        </div>
    </x-ui.card>

    <x-ui.card class="space-y-3">
        <h2 class="text-lg font-bold text-heading">{{ __('ui.sessions.roster') }} <span class="text-sm font-normal text-muted">({{ trans_choice('ui.sessions.participants_n', $roster->count(), ['count' => $roster->count()]) }})</span></h2>
        <div data-live-table class="space-y-4">
    <x-ui.table-search :total="$roster->total()" />
        @if($roster->isEmpty())
            <x-ui.empty-state icon="users" :title="trans_choice('ui.sessions.participants_n', 0)" />
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead><tr class="border-b border-line text-xs uppercase text-muted"><th class="py-2 pe-3">{{ __('ui.sessions.col_name') }}</th><th class="py-2 pe-3">{{ __('ui.sessions.tr_email') }}</th><th class="py-2 pe-3">{{ __('ui.sessions.col_company') }}</th><th></th></tr></thead>
                    <tbody class="divide-y divide-line">
                        @foreach($roster as $p)
                            <tr>
                                <td class="py-2 pe-3 text-ink">{{ $p->user->name }}</td><td class="py-2 pe-3 text-muted">{{ $p->user->email }}</td><td class="py-2 pe-3 text-muted">{{ $p->company ? strtoupper($p->company) : '—' }}</td>
                                <td class="py-2 text-end"><form method="post" action="{{ route('sessions.participants.remove', [$session->id, $p->user_id]) }}" onsubmit="return confirm(@js(__('ui.sessions.remove_confirm')))">@csrf @method('DELETE')<button class="cursor-pointer text-sm text-danger-text hover:underline">{{ __('ui.sessions.remove') }}</button></form></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-ui.card>
</div>
@endsection
