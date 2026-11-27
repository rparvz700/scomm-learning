@props(['records', 'certificates', 'user'])
@php($paged = \App\Support\TableSearch::collection($records, request(), fn ($r) => (string) $r->item->title, 25, 'tq', 'tp'))
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">{{ $user->name }} · {{ __('ui.transcript.intro') }}</p>
        <x-ui.button :href="route('transcript', ['format' => 'pdf'])" variant="outline" size="sm" icon="download">{{ __('ui.transcript.download_pdf') }}</x-ui.button>
    </div>
    @if($records->isEmpty())
        <x-ui.card><x-ui.empty-state icon="file-alt" :title="__('ui.transcript.none')" /></x-ui.card>
    @else
        <div data-live-table class="space-y-4">
        <x-ui.table-search name="tq" page-name="tp" :total="$paged->total()" />
        <div class="overflow-x-auto rounded-md border border-line bg-surface">
            <table class="table-ui w-full text-sm">
                <thead><tr><th scope="col" class="text-start">{{ __('ui.transcript.item') }}</th><th scope="col" class="text-start">{{ __('ui.transcript.completed') }}</th><th scope="col" class="text-start">{{ __('ui.transcript.certificate') }}</th></tr></thead>
                <tbody>
                @foreach($paged as $record)
                    @php($cert = $certificates->get($record->learning_item_id))
                    <tr>
                        <td>{{ $record->item->title }}</td>
                        <td>{{ $record->completed_at?->translatedFormat('j F Y') }}</td>
                        <td>@if($cert)<a href="{{ $cert->verifyUrl() }}" class="text-link">{{ $cert->code }}</a>@endif</td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $paged->links() }}
        </div>
    @endif
</div>
