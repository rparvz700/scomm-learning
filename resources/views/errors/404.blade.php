@if(config('lms.theme') === 'summit' && vite_ready())
    @include('errors._summit', ['code' => 404])
@else
    @include(theme('404'))
@endif
