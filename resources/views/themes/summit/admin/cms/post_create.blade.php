@extends('themes.summit.layouts.app')
@section('title', $title)
@section('content')
<div class="container-page max-w-4xl space-y-4 py-6"><h1 class="text-3xl font-bold text-heading">{{ $title }}</h1><x-ui.card>@include('themes.summit.admin.cms._editor', ['back' => 'posts', 'post' => $post ?? null])</x-ui.card></div>
@endsection
