@props(['name' => null, 'label' => null])
<label class="inline-flex cursor-pointer items-center gap-2 text-sm text-ink">
    <input type="checkbox" @if($name) name="{{ $name }}" @endif {{ $attributes->class(['size-4 rounded-sm border-line accent-[var(--navy-700)] dark:accent-[var(--blue-500)]']) }}>
    @if($label)<span>{{ $label }}</span>@endif{{ $slot }}
</label>
