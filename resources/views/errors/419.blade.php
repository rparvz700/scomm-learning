@extends(config('lms.theme') === 'summit' && vite_ready() ? 'errors._summit_layout' : 'errors::minimal')
@section('title', __('Error'))
@section('code', '419')
@section('message', __('Page Expired'))
