<form method="POST" action="" class="space-y-4">@csrf
    <x-ui.field name="title" :label="__('ui.admin.title')" required><x-ui.input name="title" :value="old('title', $post->title ?? '')" maxlength="220" required /></x-ui.field>
    <x-ui.field name="post_content" :label="__('ui.admin.content')" required><x-ui.textarea name="post_content" id="post_content" rows="14">{{ old('post_content', $post->post_content ?? '') }}</x-ui.textarea></x-ui.field>
    <div class="flex gap-2"><x-ui.button type="submit">{{ __('ui.common.save') }}</x-ui.button><x-ui.button :href="route($back)" variant="ghost">{{ __('ui.common.cancel') }}</x-ui.button></div>
</form>
@push('scripts')
    <script src="{{ asset('assets/plugins/ckeditor/ckeditor.js') }}"></script>
    <script>if (window.CKEDITOR) { CKEDITOR.replace('post_content', { removeButtons: 'Source,Image' }); }</script>
@endpush
