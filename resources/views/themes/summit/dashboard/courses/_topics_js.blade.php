@push('scripts')
<script>
    window.topics = function (initial = '') {
        return {
            category: initial, options: null,
            async load() {
                if (!this.category) { this.options = ''; return; }
                const body = new URLSearchParams({ category_id: this.category, _token: '{{ csrf_token() }}' });
                const r = await fetch('{{ route('get_topic_options') }}', { method: 'POST', body, credentials: 'same-origin', headers: { Accept: 'application/json' } });
                this.options = (await r.json()).options_html;
            },
        };
    };
</script>
@endpush
