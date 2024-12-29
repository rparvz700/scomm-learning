
@extends(theme('dashboard.layout'))

@section('content')
{{--        {{ dd($chartData) }}--}}
    <script>
        function exportTableToCSV2() {
            /*const table = document.getElementById('myTable');
            const rows = table.querySelectorAll('tr');*/
            const csvData = [];
            let rowHeaderData = [];
            let rowData = [];
            let colV = "";

            @foreach($chartData as $topicId => $data)
                // set header
                rowHeaderData = [];
                rowData = [];

                rowHeaderData.push(`@json($data['topic'])`);
                rowData.push("Count");

                @for($l = 0; $l < $data['rating_box_count']; $l++)
                    rowHeaderData.push('{{ $l+1 }}');
                @endfor
                csvData.push(rowHeaderData);
                @for($l = 0; $l < $data['rating_box_count']; $l++)
                    colV = "";
                    @foreach($data['labels'] as $t => $d)
                        @if(($l+1) == $d)
                            colV = '{{ $data['data'][$t] }}';
                        @endif
                    @endforeach

                    rowData.push(colV);
                    colV = "";
                @endfor
                csvData.push(rowData);

            @endforeach

            let rowData2 = [];
            csvData.push('');
            csvData.push('Optional Feedback');

            @foreach($feedbacks as $f)
                colV = '{{ $f }}';
                csvData.push(colV);
                colV = "";
            @endforeach
            //csvData.push(rowData2);

            const csvContent = 'data:text/csv;charset=utf-8,' + csvData.join('\n');
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement('a');
            link.setAttribute('href', encodedUri);
            link.setAttribute('download', 'eval-detail.csv');
            document.body.appendChild(link);
            link.click();
        }
    </script>
    @if(count($chartData)> 0)
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <button onclick="exportTableToCSV2()" class="btn btn-sm btn-outline-info">Export</button>
    @foreach($chartData as $topicId => $data)
        <style>
            #ratingChart_{{ $topicId }} {
                width: 400px !important; /* Set the desired height in pixels */
                height: 120px !important; /* Set the desired height in pixels */
            }
        </style>
        <canvas id="ratingChart_{{ $topicId }}" width="250" height="70"></canvas>
        <br>
        <br>
        <script>
            // Create and configure the chart using Chart.js
            var ctx = document.getElementById('ratingChart_{{ $topicId }}').getContext('2d');
            var chart = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: @json($data['labels']),
                    datasets: [{
                        label: @json($data['topic']),
                        data: @json($data['data']),
                        backgroundColor: 'rgba(75, 192, {{ $topicId }}, 0.2)',
                        borderColor: 'rgba(75, 192, 192, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    scales: {
                        x: {
                            ticks: {
                                fontSize: 24, // Adjust the font size as needed
                            }
                        },
                        y: {
                            ticks: {
                                fontSize: 24, // Adjust the font size as needed
                            }
                        }
                    },
                    plugins: {
                        legend: {
                            labels: {
                                fontSize: 12 // Legend label font size
                            }
                        },
                        title: {
                            display: true,
                            text: 'Chart Title',
                            fontSize: 16 // Title font size
                        }
                    }
                    // Other chart customizations here
                }
            });
        </script>

    @endforeach

        <h3>Feedback:</h3>
        <hr>
        <table class="table table-striped">
        @foreach($feedbacks as $f)
            <tr>
                <td>
                    <li class="d-flex align-items-center">
                        <i class="fas fa-user-circle fa-2x mr-3"></i>
                        <div>
                            <h2></h2>
                            <p>{{ $f }}</p>
                        </div>
                    </li>
                </td>
            </tr>

        @endforeach

        </table>

    @else
        {!! no_data(null, null, 'my-5' ) !!}
    @endif

@endsection


@section('page-css')
    <link href="{{ asset('assets/plugins/select2-4.0.3/css/select2.css') }}" rel="stylesheet" />
    <link rel="stylesheet" href="{{asset('assets/plugins/bootstrap-datepicker/css/bootstrap-datetimepicker.css')}}">
@endsection



