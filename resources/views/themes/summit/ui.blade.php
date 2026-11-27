@extends('themes.summit.layouts.app')
@section('title', 'UI components')
@section('content')
<div class="container-page space-y-8 py-6">
    <x-ui.breadcrumb :items="[__('ui.nav.home') => url('/'), 'UI components' => null]" />
    <h1 class="text-3xl font-bold text-heading">UI components</h1>

    <section class="space-y-3"><h2 class="text-xl font-bold text-heading">Buttons</h2>
        <div class="flex flex-wrap gap-2">
            <x-ui.button>Primary</x-ui.button><x-ui.button variant="accent">Accent</x-ui.button>
            <x-ui.button variant="outline">Outline</x-ui.button><x-ui.button variant="ghost">Ghost</x-ui.button>
            <x-ui.button variant="danger">Danger</x-ui.button><x-ui.button size="sm" icon="plus">Small</x-ui.button>
            <x-ui.button disabled>Disabled</x-ui.button>
        </div></section>

    <section class="space-y-3"><h2 class="text-xl font-bold text-heading">Badges, avatar, rating, progress</h2>
        <div class="flex flex-wrap items-center gap-2">
            <x-ui.badge variant="mandatory">{{ __('ui.status.mandatory') }}</x-ui.badge>
            <x-ui.badge variant="info">Info</x-ui.badge><x-ui.badge variant="success">{{ __('ui.status.completed') }}</x-ui.badge>
            <x-ui.badge variant="warning">{{ __('ui.status.in_progress') }}</x-ui.badge><x-ui.badge variant="danger">{{ __('ui.status.overdue') }}</x-ui.badge>
            <x-ui.badge>Neutral</x-ui.badge>
            <x-ui.avatar name="Summit Learner" /><x-ui.avatar name="Summit Learner" size="lg" />
            <x-ui.rating :value="4.5" :count="120" />
        </div>
        <x-ui.progress :value="64" label="Course progress" class="max-w-md" />
    </section>

    <section class="space-y-3"><h2 class="text-xl font-bold text-heading">Form</h2>
        <x-ui.card class="max-w-xl space-y-4">
            <x-ui.field name="demo_text" label="Text" hint="Helper text" required><x-ui.input name="demo_text" placeholder="Type here" /></x-ui.field>
            <x-ui.field name="demo_err" label="With error" error="This field is required"><x-ui.input name="demo_err" :invalid="true" /></x-ui.field>
            <x-ui.field name="demo_sel" label="Select"><x-ui.select name="demo_sel"><option>One</option><option>Two</option></x-ui.select></x-ui.field>
            <x-ui.field name="demo_area" label="Textarea"><x-ui.textarea name="demo_area" /></x-ui.field>
            <x-ui.checkbox label="Checkbox" /> <x-ui.switch label="Switch" />
        </x-ui.card></section>

    <section class="space-y-3"><h2 class="text-xl font-bold text-heading">Alerts</h2>
        <x-ui.alert type="info" title="Info">Informational message.</x-ui.alert>
        <x-ui.alert type="success">Saved successfully.</x-ui.alert>
        <x-ui.alert type="warning">Be careful.</x-ui.alert>
        <x-ui.alert type="danger" dismissible>Something failed.</x-ui.alert></section>

    <section class="space-y-3"><h2 class="text-xl font-bold text-heading">Tabs, accordion, modal, toast</h2>
        <x-ui.tabs default="a" :tabs="['a' => 'Overview', 'b' => 'Content']">
            <x-ui.tab-panel name="a" class="py-4">Overview panel</x-ui.tab-panel>
            <x-ui.tab-panel name="b" class="py-4">Content panel</x-ui.tab-panel>
        </x-ui.tabs>
        <div><x-ui.accordion title="Section 1" meta="3 lectures" :open="true">Lecture list</x-ui.accordion><x-ui.accordion title="Section 2">More</x-ui.accordion></div>
        <div class="flex gap-2">
            <x-ui.button variant="outline" x-on:click="$dispatch('open-modal-demo')">Open modal</x-ui.button>
            <x-ui.button variant="outline" x-on:click="toast('Hello from toast')">Show toast</x-ui.button>
        </div>
        <x-ui.modal name="demo" title="Demo modal">Modal body.</x-ui.modal></section>

    <section class="space-y-3"><h2 class="text-xl font-bold text-heading">Empty state</h2>
        <x-ui.card><x-ui.empty-state title="{{ __('ui.notifications.empty') }}" text="Nothing to show yet." /></x-ui.card></section>
</div>
@endsection
