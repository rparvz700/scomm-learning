<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.9.359/pdf_viewer.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.9.359/pdf.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.9.359/pdf.worker.min.js"></script>

<!-- Swiper CSS -->
<link rel="stylesheet" href="https://unpkg.com/swiper/swiper-bundle.min.css">

<!-- Add Swiper library script here -->
<script src="https://unpkg.com/swiper/swiper-bundle.min.js"></script>
<style>
    .swiper-container {
        position: relative; /* Ensure relative positioning for the container */
    }

    .swiper-button-prev,
    .swiper-button-next {
        position: absolute; /* Set absolute positioning for the buttons */
        top: 50%; /* Center vertically within the swiper-container */
        transform: translateY(-50%); /* Adjust for vertical centering */
    }

    .swiper-button-prev {
        left: 10px; /* Adjust the left positioning as needed */
    }

    .swiper-button-next {
        right: 10px; /* Adjust the right positioning as needed */
    }

    .swiper-container {
        position: relative;
        overflow: hidden; /* Hide overflow content */
    }


    .discusion-calltoaction-wrap {
        height: 70%;
    }


</style>

<div id="course-discussion-wrap">

    <div class="discusion-calltoaction-wrap text-center py-4 bg-dark-blue text-white my-4">
        <div id="content-discussions-list-wrap">
            <div class="swiper-container">
                <div class="swiper-wrapper" id="pdf-container-{{$content->id}}">
                    <!-- PDF slides will be added here -->
                </div>
                <div class="swiper-button-prev"></div>
                <div class="swiper-button-next"></div>
            </div>
        </div>
    </div>




        <script>
            // Specify the worker script URL
            window.pdfWorkerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/2.9.359/pdf.worker.min.js';

            // Configure GlobalWorkerOptions.workerSrc
            if ('undefined' !== typeof window.pdfjsDistBuildPdf) {
                pdfjsDistBuildPdf.GlobalWorkerOptions.workerSrc = window.pdfWorkerSrc;
            }

            @php
                $slug_ext = $content->slug_ext;
            @endphp
            // URL to your PDF file
            const pdfUrl = '{{ asset('uploads/'.$slug_ext) }}';
            console.log('{{ $slug_ext }}')

            // Initialize Swiper slider
            const mySwiper = new Swiper('.swiper-container', {
                navigation: {
                    nextEl: '.swiper-button-next',
                    prevEl: '.swiper-button-prev',
                },
            });

            // Load PDF and add slides
            pdfjsLib.getDocument(pdfUrl).promise.then(function(pdfDoc) {
            const numPages = pdfDoc.numPages;
            const pdfContainer = document.getElementById('pdf-container-{{ $content->id }}');

            // Define a function for sequential page rendering
            function renderPage(pageNum) {
                pdfDoc.getPage(pageNum).then(function(page) {
                    const canvas = document.createElement('canvas');
                    const context = canvas.getContext('2d');
                    // const viewport = page.getViewport({ scale: .65 });
                    const viewport = page.getViewport({ scale: 1 });
                    console.log("Page#" + pageNum);

                    canvas.height = viewport.height;
                    canvas.width = viewport.width;

                    const renderContext = {
                        canvasContext: context,
                        viewport: viewport
                    };

                    // Render page content on the canvas
                    page.render(renderContext).promise.then(function() {
                        // Create a new slide with the canvas
                        const slide = document.createElement('div');
                        slide.className = 'swiper-slide';
                        slide.appendChild(canvas);

                        // Append the slide to the Swiper container
                        pdfContainer.appendChild(slide);

                        // Update Swiper after adding a new slide
                        mySwiper.update();

                        // Continue rendering the next page if available
                        if (pageNum < numPages) {
                            renderPage(pageNum + 1);
                        }
                    });
                });
            }

            // Start rendering the first page
            renderPage(1);
        });
        </script>


</div>
