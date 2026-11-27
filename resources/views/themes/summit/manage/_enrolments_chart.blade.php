@php($max = max(1, max($chart)))
<x-ui.card class="space-y-3">
    <h2 class="text-lg font-bold text-heading">{{ __('ui.admin.enrolments_month') }}</h2>
    <div class="flex h-40 items-end gap-1" role="img" aria-label="{{ __('ui.admin.enrolments_month') }}: {{ array_sum($chart) }}">
        @foreach($chart as $day => $n)<div class="flex h-full flex-1 items-end"><div class="w-full rounded-t-sm bg-brand" style="height: {{ max(2, (int) round($n * 100 / $max)) }}%" title="{{ $day }}: {{ $n }}"></div></div>@endforeach
    </div>
    <p class="flex justify-between text-xs text-muted"><span>{{ array_key_first($chart) }}</span><span>{{ array_key_last($chart) }}</span></p>
</x-ui.card>
