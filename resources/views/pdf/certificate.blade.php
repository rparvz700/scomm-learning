@php
    $backgroundImage = base64_encode(file_get_contents(public_path('assets/images/certificate-bg.png')));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SComm Certificate</title>
    <style>
        * {	margin: 0;padding: 0;box-sizing: border-box; }
        body {
            -webkit-print-color-adjust: exact;
            font-family: 'DejaVu Sans', sans-serif;
            color: #232835;
            font-size: 21px;
            font-weight: 500;
        }
        @page { margin: 0px; }
        main {
            margin: auto;
            width: 100%;
            height: 100%;
            text-align: center;
            background-size: cover;
            background-repeat: no-repeat;
            background-image: url('data:image/png;base64,{{ $backgroundImage }}');
        }
        h2 {
            font-size: 33px;
            font-weight: 500;
        }
        h3 {
            font-weight: 500;
        }
        h2.title {
            padding-top: 200px;
            margin-top: 30px;
            text-transform: uppercase;
            font-size: 48px;
            color: #0a0a0a;
        }
        h2.name {
            margin-bottom: 30px;
            margin-top: 24px;
            font-weight: 900;
            text-transform: uppercase;
            text-underline: #0a0a0a;
            text-decoration: underline;
            text-underline-offset: 1em;
        }
        h3.course {
            font-size: 16px;
            margin-bottom: 5px;
            font-weight: bold;
        }
        p.grey-text {
            color: #adadad;
            font-size: 13px;
            font-weight: 400;
        }

        .signature {
            margin-top: 40px;
        }
    </style>
</head>
<body>
<main>
    <h2 class="title">Certificate</h2>
    <p>OF COMPLETION</p>
    <h2 class="name">{{ $name }}</h2>
    <p>IS HEREBY AWARDED THIS CERTIFICATE FOR THE SUCCESSFUL COMPLETION OF</p>
    <h3 class="course">{{ $course_title }} ON {{ $date_compl }}</h3>

    @isset($code)
        <p class="grey-text" style="margin-top: 24px;">Certificate no. {{ $code }} &middot; Verify at {{ $verify_url }}</p>
    @endisset

    <img class="signature" style="height: 100px;" src="data:image/png;base64,{{ base64_encode(file_get_contents(public_path('assets/images/chro_sig2.png'))) }}" alt="">

</main>
</body>
</html>
