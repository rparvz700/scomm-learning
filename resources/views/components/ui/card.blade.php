@props(['padding' => true, 'hover' => false])
<div {{ $attributes->class(['overflow-hidden rounded-md border border-line bg-surface', 'p-4' => $padding, 'motion-lift' => $hover]) }}>{{ $slot }}</div>
