@extends('themes.summit.layouts.app')
@section('title', __('ui.inst.enrolment_requests'))
@section('content')
<div class="container-page max-w-5xl space-y-4 py-6">
    <x-ui.breadcrumb :items="[__('ui.manage.group_lnd') => route('manage', 'lnd'),__('ui.inst.enrolment_requests') => null]" />
    <h1 class="text-3xl font-bold text-heading">{{ __('ui.inst.enrolment_requests') }}</h1>
<div data-live-table class="space-y-4">
    <x-ui.table-search :total="$pending->total()" />
    @if($pending->isEmpty())<x-ui.card><x-ui.empty-state icon="user-check" :title="__('ui.inst.no_requests')" /></x-ui.card>@else
    <div class="overflow-x-auto"><table class="table-ui"><thead><tr><th scope="col">{{ __('ui.inst.student') }}</th><th scope="col">{{ __('ui.studio.course') }}</th><th scope="col">{{ __('ui.inst.requested') }}</th><th></th></tr></thead><tbody>
        @foreach($pending as $e)
            <tr><td><strong>{{ $e->student?->name }}</strong><br><span class="text-xs text-muted">{{ $e->student?->email }} {{ $e->student?->emp_id }}</span></td><td>{{ $e->course?->title }}</td><td>{{ $e->enrolled_at?->translatedFormat('j M Y H:i') }}</td>
                <td><form method="POST" action="{{ route('enrollment_decide', $e->id) }}" class="flex justify-end gap-2">@csrf
                    <x-ui.button type="submit" name="decision" value="approve" size="sm" icon="check">{{ __('ui.inst.approve_enrolment') }}</x-ui.button>
                    <x-ui.button type="submit" name="decision" value="reject" size="sm" variant="outline" onclick="return confirm({{ \Illuminate\Support\Js::from(__('ui.inst.reject_confirm')) }})">{{ __('ui.inst.reject') }}</x-ui.button></form></td></tr>
        @endforeach</tbody></table></div>{{ $pending->links() }}@endif
</div>
</div>
@endsection
