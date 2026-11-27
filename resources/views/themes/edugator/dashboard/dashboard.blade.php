@extends(theme('dashboard.layout'))

@section('content')
    <div class="row">
        <div class="col-lg-4 col-md-6">
            <div class="dashboard-card mb-3 d-flex border p-3 bg-light">
                <div class="card-icon mr-2">
                    <span><i class="la la-user"></i> </span>
                </div>

                <div class="card-info">
                    <div class="text-value"><h4>{{ $enrolledCount }}</h4></div>
                    <div>Courses Enrolled</div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="dashboard-card mb-3 d-flex border p-3 bg-light">
                <div class="card-icon mr-2">
                    <span><i class="la la-check-circle"></i> </span>
                </div>

                <div class="card-info">
                    <div class="text-value"><h4>{{ $completedCount }}</h4></div>
                    <div>Courses Completed</div>
                </div>
            </div>
        </div>

        <div class="col-lg-4 col-md-6">
            <div class="dashboard-card mb-3 d-flex border p-3 bg-light">
                <div class="card-icon mr-2">
                    <span><i class="la la-star-half-alt"></i> </span>
                </div>

                <div class="card-info">
                    <div class="text-value"><h4>{{ $myReviewsCount }}</h4></div>
                    <div>My Reviews</div>
                </div>
            </div>
        </div>
    </div>

    @if($chartData)
        <div class="p-4 bg-white">
            <h4 class="mb-4">New enrolments in my courses ({{ date('M') }})</h4>

            <canvas id="ChartArea"></canvas>
        </div>
    @endif
@endsection

@section('page-js')
    @if($chartData)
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
    @endif
@endsection
