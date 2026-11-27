{{-- PDF slide viewer. Expects $content (Media) and $attachment (Attachment). All libraries are served locally. --}}
@once
    <link rel="stylesheet" href="{{ asset('assets/vendor/swiper/swiper-bundle.min.css') }}">
    <script src="{{ asset('assets/vendor/swiper/swiper-bundle.min.js') }}"></script>
    <style>
        .pdf-swiper { position: relative; overflow: hidden; }
        .pdf-swiper canvas { max-width: 100%; height: auto; }
        .pdf-swiper .swiper-button-prev, .pdf-swiper .swiper-button-next { top: 50%; transform: translateY(-50%); }
        .pdf-swiper .swiper-button-prev { left: 10px; }
        .pdf-swiper .swiper-button-next { right: 10px; }
    </style>
@endonce

<div class="course-pdf-viewer my-4 bg-dark-blue text-white text-center py-4">
    <div class="swiper pdf-swiper" id="pdf-swiper-{{ $attachment->id }}">
        <div class="swiper-wrapper" id="pdf-container-{{ $attachment->id }}"></div>
        <div class="swiper-button-prev"></div>
        <div class="swiper-button-next"></div>
    </div>
</div>

<script type="module">
    import * as pdfjsLib from '{{ asset('assets/vendor/pdfjs/pdf.min.mjs') }}';

    pdfjsLib.GlobalWorkerOptions.workerSrc = '{{ asset('assets/vendor/pdfjs/pdf.worker.min.mjs') }}';

    const swiper = new Swiper('#pdf-swiper-{{ $attachment->id }}', {
        navigation: {nextEl: '#pdf-swiper-{{ $attachment->id }} .swiper-button-next', prevEl: '#pdf-swiper-{{ $attachment->id }} .swiper-button-prev'},
    });
    const container = document.getElementById('pdf-container-{{ $attachment->id }}');

    // isEvalSupported:false closes the font-eval code path used by the pdf.js script injection bug (CVE-2024-4367).
    const pdf = await pdfjsLib.getDocument({url: '{{ route('attachment_view', $attachment->hash_id) }}', isEvalSupported: false}).promise;

    for (let number = 1; number <= pdf.numPages; number++) {
        const page = await pdf.getPage(number);
        const viewport = page.getViewport({scale: 1});
        const canvas = document.createElement('canvas');
        canvas.width = viewport.width;
        canvas.height = viewport.height;
        await page.render({canvasContext: canvas.getContext('2d'), viewport}).promise;

        const slide = document.createElement('div');
        slide.className = 'swiper-slide';
        slide.appendChild(canvas);
        container.appendChild(slide);
        swiper.update();
    }
</script>
