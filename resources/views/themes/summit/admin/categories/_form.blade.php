<form method="POST" action="" class="space-y-4">@csrf
    <x-ui.field name="category_name" :label="__('ui.org.name')" required><x-ui.input name="category_name" :value="old('category_name', $category->category_name ?? '')" maxlength="191" required /></x-ui.field>
    <x-ui.field name="parent" :label="__('ui.admin.parent')"><x-ui.select name="parent"><option value="">—</option>
        @foreach($categories as $parent)<option value="{{ $parent->id }}" @selected((int) old('parent', $category->category_id ?? 0) === $parent->id)>{{ $parent->category_name }}</option>
            @foreach($parent->sub_categories as $child)<option value="{{ $child->id }}" @selected((int) old('parent', $category->category_id ?? 0) === $child->id)>— {{ $child->category_name }}</option>@endforeach
        @endforeach</x-ui.select></x-ui.field>
    <x-ui.field name="icon_class" :label="__('ui.admin.icon')" :hint="__('ui.admin.icon_hint')"><x-ui.input name="icon_class" :value="old('icon_class', $category->icon_class ?? '')" placeholder="la-folder" /></x-ui.field>
    <x-ui.field name="status" :label="__('ui.learning.status')"><x-ui.select name="status"><option value="1" @selected((string) old('status', $category->status ?? 1) === '1')>{{ __('ui.paths.status_published') }}</option><option value="0" @selected((string) old('status', $category->status ?? 1) === '0')>{{ __('ui.paths.status_draft') }}</option></x-ui.select></x-ui.field>
    <div class="flex gap-2"><x-ui.button type="submit">{{ __('ui.common.save') }}</x-ui.button><x-ui.button :href="route('category_index')" variant="ghost">{{ __('ui.common.cancel') }}</x-ui.button></div>
</form>
