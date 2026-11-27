@if(session('success') || session('status'))
    <x-ui.alert type="success" dismissible class="mb-4">{{ session('success') ?? session('status') }}</x-ui.alert>
@endif
@if(session('error'))
    <x-ui.alert type="danger" dismissible class="mb-4">{{ session('error') }}</x-ui.alert>
@endif
@if(session('warning'))
    <x-ui.alert type="warning" dismissible class="mb-4">{{ session('warning') }}</x-ui.alert>
@endif
