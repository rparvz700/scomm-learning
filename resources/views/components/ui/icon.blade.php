@props(['name', 'class' => ''])
<i {{ $attributes->merge(['class' => "la la-{$name} {$class}"]) }} aria-hidden="true"></i>
