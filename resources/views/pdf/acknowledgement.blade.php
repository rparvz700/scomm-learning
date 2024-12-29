<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SComm Acknowledgement</title>
    <style>
        @import url('https://fonts.googleapis.com/css?family=Roboto:400,500,700&display=swap');
        @import url('https://fonts.cdnfonts.com/css/montserrat');
        * {	margin: 0;padding: 0;box-sizing: border-box; }
        body {
            -webkit-print-color-adjust: exact;
            font-family: 'montserrat';
            color: #232835;
            font-size: 21px;
            font-weight: 500;
            padding: 80px;
        }
        @page { margin: 0px; }
        main {
            margin: auto;
            width: 100%;
            height: 100%;
            padding: 80px;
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
            text-align: center;
            text-underline: #0a0a0a;
            text-decoration: underline;
            text-underline-offset: 1em;
            font-size: 14px;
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

        p {
            font-size: 11px;
        }

        .acknowledgement-logo {

        }

        .disabled-text {
            color: grey;
        }
    </style>
</head>
<body>
<main>
    <img class="acknowledgement-logo" src="{{ asset('assets/images/ack_scl_logo.png') }}" alt="">
    <h2 class="name">Code of Conduct Acknowledgement</h2>
    <p>I, {{ $name }}, an employee of Summit Communications Limited, hereby acknowledge that I have completed the e-learning training on the
        Code of Conduct organized by Summit Communications Human Resources team. It serves as a framework to ensure ethical conduct, maintain a respectful
        and inclusive work environment, and uphold the reputation and values of our organization. </p>
    <p>I have read and understood the Code of Conduct fully and agree to abide by its principles and guidelines</p>
    <br><br>
    <p>Employee Name: {{ $name }}</p>
    <p>Employee ID: {{ $employee_id }}</p>
    <p>Date: {{ $date_acknowledged }}</p>

    <p>Signature: _____________________________</p>

    <p class="disabled-text">[This is an electronically generated acknowledgement receipt, hence does not require signature] </p>


</main>
</body>
</html>
