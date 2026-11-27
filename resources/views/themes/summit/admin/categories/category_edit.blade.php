@extends('themes.summit.layouts.app')
@section('title', __('ui.common.edit'))
@section('content')
<div class="container-page max-w-xl space-y-4 py-6"><h1 class="text-3xl font-bold text-heading">{{ $category->category_name }}</h1><x-ui.card>@include('themes.summit.admin.categories._form')</x-ui.card></div>
@endsection
