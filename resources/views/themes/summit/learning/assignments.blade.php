@extends('themes.summit.layouts.app')
@section('title', __('ui.learning.assignments_title'))
@section('content')
<div class="container-page space-y-8 py-6">
    <x-ui.breadcrumb :items="[__('ui.nav.admin') => route('manage', 'admin'), __('ui.learning.assignments_title') => null]" />
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-3xl font-bold text-heading">{{ __('ui.learning.assignments_title') }}</h1>
        <x-ui.button :href="route('learning.compliance')" variant="outline" size="sm" icon="chart-bar">{{ __('ui.learning.compliance_title') }}</x-ui.button>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <x-ui.card class="space-y-4">
            <h2 class="text-lg font-bold text-heading">{{ __('ui.learning.assign_group') }}</h2>
            <form method="POST" action="{{ route('learning.assignments.store') }}" class="space-y-3" x-data="{ type: '{{ old('target_type', 'company') }}' }">@csrf
                <x-ui.field name="learning_item_id" :label="__('ui.learning.item')" required>
                    <x-ui.select name="learning_item_id" required>@foreach($items->groupBy('type') as $type => $group)<optgroup label="{{ __('ui.learning.type_'.$type) }}">@foreach($group as $item)<option value="{{ $item->id }}" @selected(old('learning_item_id') == $item->id)>{{ $item->title }}</option>@endforeach</optgroup>@endforeach</x-ui.select>
                </x-ui.field>
                <x-ui.field name="target_type" :label="__('ui.learning.target')" required>
                    <x-ui.select name="target_type" x-model="type">
                        @foreach(['company', 'department', 'designation', 'user'] as $t)<option value="{{ $t }}">{{ __('ui.learning.target_'.$t) }}</option>@endforeach
                    </x-ui.select>
                </x-ui.field>
                <x-ui.field name="target_id" :label="__('ui.learning.who')" required>
                    <x-ui.select name="target_id" x-show="type === 'company'" x-bind:disabled="type !== 'company'">@foreach($companies as $c)<option value="{{ $c->slug }}">{{ $c->name }}</option>@endforeach</x-ui.select>
                    <x-ui.select name="target_id" x-show="type === 'department'" x-bind:disabled="type !== 'department'">@foreach($departments as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</x-ui.select>
                    <x-ui.select name="target_id" x-show="type === 'designation'" x-bind:disabled="type !== 'designation'">@foreach($designations as $d)<option value="{{ $d->id }}">{{ $d->name }}</option>@endforeach</x-ui.select>
                    <x-ui.input name="target_id" type="email" x-show="type === 'user'" x-bind:disabled="type !== 'user'" :placeholder="__('ui.auth.email')" />
                </x-ui.field>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.field name="due_at" :label="__('ui.learning.due')"><x-ui.input name="due_at" type="date" :value="old('due_at')" /></x-ui.field>
                    <x-ui.field name="reminder_days" :label="__('ui.learning.reminders')" :hint="__('ui.learning.reminders_hint')"><x-ui.input name="reminder_days" :value="old('reminder_days', '7,1')" /></x-ui.field>
                </div>
                <x-ui.button type="submit">{{ __('ui.learning.assign') }}</x-ui.button>
            </form>
        </x-ui.card>

        <x-ui.card class="space-y-4">
            <h2 class="text-lg font-bold text-heading">{{ __('ui.learning.assign_list') }}</h2>
            <form method="POST" action="{{ route('learning.assignments.import') }}" enctype="multipart/form-data" class="space-y-3">@csrf
                <x-ui.field name="learning_item_id" :label="__('ui.learning.item')" required>
                    <x-ui.select name="learning_item_id" required>@foreach($items->groupBy('type') as $type => $group)<optgroup label="{{ __('ui.learning.type_'.$type) }}">@foreach($group as $item)<option value="{{ $item->id }}">{{ $item->title }}</option>@endforeach</optgroup>@endforeach</x-ui.select>
                </x-ui.field>
                <x-ui.field name="emails" :label="__('ui.learning.emails')" :hint="__('ui.learning.emails_hint')"><x-ui.textarea name="emails" rows="4" /></x-ui.field>
                <x-ui.field name="file" :label="__('ui.learning.csv_file')"><input type="file" id="file" name="file" accept=".csv,.txt" class="block w-full text-sm"></x-ui.field>
                <x-ui.field name="due_at" :label="__('ui.learning.due')"><x-ui.input name="due_at" type="date" /></x-ui.field>
                <x-ui.button type="submit" variant="outline">{{ __('ui.learning.import') }}</x-ui.button>
            </form>
        </x-ui.card>
    </div>

    <section>
        <h2 class="mb-3 text-lg font-bold text-heading">{{ __('ui.learning.recent') }}</h2>
        <div data-live-table class="space-y-4">
    <x-ui.table-search :total="$recent->total()" />
        <div class="overflow-x-auto"><table class="table-ui">
            <thead><tr><th scope="col">{{ __('ui.learning.item') }}</th><th scope="col">{{ __('ui.learning.target') }}</th><th scope="col">{{ __('ui.learning.due') }}</th><th scope="col"><span class="sr-only">{{ __('ui.common.delete') }}</span></th></tr></thead>
            <tbody>
            @forelse($recent as $a)
                <tr><td>{{ $a->item?->title }}</td><td>{{ __('ui.learning.target_'.$a->target_type) }}: {{ $a->target_id }}</td><td>{{ $a->due_at?->translatedFormat('j M Y') }}</td>
                    <td><form method="POST" action="{{ route('learning.assignments.destroy', $a) }}">@csrf @method('DELETE')<button class="cursor-pointer text-danger-text" aria-label="{{ __('ui.common.delete') }}"><x-ui.icon name="trash" /></button></form></td></tr>
            @empty
                <tr><td colspan="4" class="text-muted">{{ __('ui.my.empty') }}</td></tr>
            @endforelse
            </tbody></table></div>
        {{ $recent->links() }}
        </div>
    </section>
</div>
@endsection
