@props(['name' => null, 'label' => null, 'checked' => false])
<label x-data="{ on: {{ $checked ? 'true' : 'false' }} }" class="inline-flex cursor-pointer items-center gap-3 text-sm text-ink">
    <input type="checkbox" class="sr-only" @if($name) name="{{ $name }}" value="1" @endif x-model="on" {{ $attributes }}>
    <span class="relative h-6 w-11 rounded-full transition-colors" :class="on ? 'bg-brand' : 'bg-line'" aria-hidden="true">
        <span class="absolute top-0.5 left-0.5 size-5 rounded-full bg-white shadow transition-transform duration-200 ease-[cubic-bezier(.34,1.25,.64,1)]" :class="on ? 'translate-x-5' : ''"></span>
    </span>
    @if($label)<span>{{ $label }}</span>@endif
</label>
