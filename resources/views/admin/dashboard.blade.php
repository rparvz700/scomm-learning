@extends('layouts.admin')

@section('content')

    @php
        $tiles = [
            ['icon' => 'la-user', 'label' => 'Users', 'value' => $stats['users']],
            ['icon' => 'la-chalkboard-teacher', 'label' => 'Published courses', 'value' => $stats['courses']],
            ['icon' => 'la-user-check', 'label' => 'Enrolments', 'value' => $stats['enrolments']],
            ['icon' => 'la-hourglass', 'label' => 'Enrolments awaiting approval', 'value' => $stats['pending_enrolments']],
            ['icon' => 'la-clock', 'label' => 'Courses awaiting approval', 'value' => $stats['pending_courses']],
        ];
    @endphp

    <div class="row">
        @foreach($tiles as $tile)
            <div class="col-lg-3 col-md-6">
                <div class="dashboard-card mb-3 d-flex border p-3 bg-light">
                    <div class="card-icon mr-2"><span><i class="la {{ $tile['icon'] }}"></i></span></div>
                    <div class="card-info">
                        <div class="text-value"><h4>{{ $tile['value'] }}</h4></div>
                        <div>{{ $tile['label'] }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="p-4 bg-white mt-3">
        <h4 class="mb-4">Enrolments this month ({{ date('M') }})</h4>
        <canvas id="ChartArea"></canvas>
    </div>

@endsection

@section('page-js')
    <script src="{{ asset('assets/plugins/chartjs/Chart.min.js') }}"></script>
    <script>
        var ctx = document.getElementById("ChartArea").getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: @json(array_keys($chartData)),
                datasets: [{
                    label: 'Enrolments',
                    backgroundColor: '#216094',
                    borderColor: '#216094',
                    data: @json(array_values($chartData)),
                    borderWidth: 2,
                    fill: false,
                    lineTension: 0,
                }]
            },
            options: {
                scales: {yAxes: [{ticks: {min: 0, beginAtZero: true, precision: 0}}]},
                legend: {display: false}
            }
        });
    </script>
@endsection
