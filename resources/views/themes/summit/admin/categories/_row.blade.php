<div class="flex items-center justify-between gap-2 py-1.5">
    <span class="flex items-center gap-2 {{ $depth === 0 ? 'font-bold text-heading' : 'text-sm' }}">@if($category->icon_class)<i class="la {{ $category->icon_class }}" aria-hidden="true"></i>@endif {{ $category->category_name }} @if(! $category->status)<x-ui.badge>{{ __('ui.paths.status_draft') }}</x-ui.badge>@endif</span>
    <span class="flex items-center gap-1">
        <a href="{{ route('category_edit', $category->id) }}" class="rounded-sm p-1.5 text-link hover:bg-surface-2" aria-label="{{ __('ui.common.edit') }}"><x-ui.icon name="edit" /></a>
        <form method="POST" action="{{ route('delete_category') }}" onsubmit="return confirm('{{ __('ui.admin.confirm_category') }}')">@csrf<input type="hidden" name="categories[]" value="{{ $category->id }}"><button class="cursor-pointer rounded-sm p-1.5 text-danger-text hover:bg-surface-2" aria-label="{{ __('ui.common.delete') }}"><x-ui.icon name="trash" /></button></form>
    </span>
</div>
