@extends('themes.summit.layouts.app')
@section('title', __('ui.admin.add_category'))
@section('content')
<div class="container-page max-w-xl space-y-4 py-6"><h1 class="text-3xl font-bold text-heading">{{ __('ui.admin.add_category') }}</h1><x-ui.card>@include('themes.summit.admin.categories._form', ['category' => null])</x-ui.card></div>
@endsection
