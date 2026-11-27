@extends(config('lms.theme') === 'summit' && vite_ready() ? 'errors._summit_layout' : 'errors::minimal')
@section('title', __('Error'))
@section('code', '500')
@section('message', __('Server Error'))
