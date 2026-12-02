@props(['group'])
@php($todo = \App\Support\Navigation::todo(auth()->user(), $group))
@if($todo)
    <section aria-label="{{ __('ui.manage.todo') }}" class="grid grid-cols-2 gap-3 md:grid-cols-3 lg:grid-cols-6">
        @foreach($todo as $row)
            <a href="{{ $row['href'] }}" @class(['flex items-center gap-3 rounded-md border p-3 hover:bg-surface-alt', 'border-brand bg-surface' => $row['count'] > 0, 'border-line bg-surface opacity-75' => $row['count'] === 0])>
                <span @class(['flex size-9 shrink-0 items-center justify-center rounded-full text-lg', 'bg-brand text-on-brand' => $row['count'] > 0, 'bg-surface-2 text-muted' => $row['count'] === 0])><x-ui.icon :name="$row['icon']" /></span>
                <span class="min-w-0"><span class="block text-xl font-bold leading-none text-heading">{{ $row['count'] }}</span><span class="mt-1 block text-xs text-muted">{{ $row['label'] }}</span></span>
            </a>
        @endforeach
    </section>
@endif
