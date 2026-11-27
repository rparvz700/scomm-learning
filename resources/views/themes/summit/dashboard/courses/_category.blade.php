<div class="grid gap-4 sm:grid-cols-2">
    <x-ui.field name="category_id" :label="__('ui.catalogue.topic')" required>
        <x-ui.select name="category_id" required x-model="category" x-on:change="load()"><option value="">—</option>@foreach($categories as $c)<option value="{{ $c->id }}" @selected((int) old('category_id', $course?->second_category_id) === $c->id)>{{ $c->category_name }}</option>@endforeach</x-ui.select>
    </x-ui.field>
    <x-ui.field name="topic_id" :label="__('ui.inst.subtopic')" required>
        <select name="topic_id" id="topic_id" required class="block h-10 w-full rounded-sm border border-line bg-surface px-3 text-sm text-ink" x-html="options">
            @foreach(($topics ?? collect()) as $t)<option value="{{ $t->id }}" @selected((int) old('topic_id', $course?->category_id) === $t->id)>{{ $t->category_name }}</option>@endforeach
        </select>
    </x-ui.field>
</div>
