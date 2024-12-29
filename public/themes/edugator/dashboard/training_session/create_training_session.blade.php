@extends(theme('dashboard.layout'))

@section('content')

    <div class="card">
        <div class="card-header">
            <h5 class="mb-0">
                <button class="btn btn-info" data-toggle="collapse" data-target="#collapseForm">
                    Add new Training Session<i class="la la-plus"></i>
                </button>
            </h5>
        </div>
        <div id="collapseForm" class="collapse">
            <div class="card-body">
                <form method="post" action="{{ route('create_training_session_post') }}" enctype="multipart/form-data">
                    @csrf

                    <div class="form-group {{ $errors->has('title') ? ' has-error' : '' }}">
                        <label for="title">{{__t('title')}}</label>
                        <div class="input-group mb-3">
                            <input type="text" name="title" class="form-control" id="title" placeholder="{{__t('Training session title here')}}" value="{{old('title')}}" data-maxlength="120" >
                            <div class="input-group-append">
                                <span class="input-group-text">120</span>
                            </div>
                        </div>
                        @if ($errors->has('title'))
                            <span class="invalid-feedback"><strong>{{ $errors->first('title') }}</strong></span>
                        @endif
                    </div>

                    <div class="form-group">
                        <label for="short_description">{{__t('short_description')}}</label>
                        <div class="input-group">
                            <textarea name="short_description" id="short_description" class="form-control" placeholder="{{__t('course_short_desc_eg')}}" data-maxlength="220"></textarea>
                            <div class="input-group-append">
                                <span class="input-group-text">220</span>
                            </div>
                        </div>
                    </div>


                    <div class="form-row my-3">
                        <div class="col">
                            <div class="form-group">
                                <label for="requirements">{{__t('Session Thumbnail')}}</label>
                                {!! image_upload_form('thumbnail_id', null, [750,422]) !!}
                                <small class="form-text text-muted"> {{__t('session_img_guide')}}</small>
                            </div>
                        </div>
                    </div>




                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('session_start_time') ? ' has-error' : '' }}">
                                <label for="session_start_time">{{__t('Session Start time')}}</label>
                                <div class="input-group mb-3">
                                    <input type="datetime-local" class="form-control" format="DD/MM/YYYY, hh:mm:ss" name="session_start_time">
                                    <span class="add-on">
                          <i data-time-icon="icon-time" data-date-icon="icon-calendar">
                          </i>
                        </span>
                                </div>
                                @if ($errors->has('session_start_time'))
                                    <span class="invalid-feedback"><strong>{{ $errors->first('session_start_time') }}</strong></span>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('session_end_time') ? ' has-error' : '' }}">
                                <label for="session_start_time">{{__t('Session end time')}}</label>
                                <div class="input-group mb-3">
                                    <input type="datetime-local" class="form-control" format="DD/MM/YYYY, hh:mm:ss" name="session_end_time">
                                    <span class="add-on">
                          <i data-time-icon="icon-time" data-date-icon="icon-calendar">
                          </i>
                        </span>
                                </div>
                                @if ($errors->has('session_end_time'))
                                    <span class="invalid-feedback"><strong>{{ $errors->first('session_end_time') }}</strong></span>
                                @endif
                            </div>
                        </div>
                    </div>




                    <div class="form-group">
                        <label for="short_description">{{__t('Bulk Participant Assignment')}}</label>
                        <a title="Download Template" class="btn btn-outline-success btn-sm" onclick="download_template()"><i class="la la-download"></i></a>
                        <div class="input-group">
                            <input type="file" name="bulk_learners" id="bulk_learners" class="form-control" />

                            <a onclick="loadAndDisplayCSV()" class="btn btn-success text-light">Upload</a>

                        </div>
                    </div>


                    <div class="form-group">
                        <table id="csvData" border="1">
                            <!-- CSV data will be displayed here -->
                        </table>
                    </div>


                    <button type="submit" class="btn btn-outline-info"> <i class="la la-save"></i> {{__t('Create Training Session')}}</button>
                </form>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h3>Training Sessions</h3>
            <div class="row">
                <div class="col-md-12">
                    <table class="table table-striped table-bordered">
                        <tbody>
                            <tr>
                                <th>SL</th>
                                <th>Training Title</th>
                                <th>Start Time</th>
                                <th>End Time</th>
                                <th>Action</th>
                            </tr>
                            @foreach($training_sessions as $key => $ts)

                                <tr>
                                    <td>{{ $key + 1 }}</td>
                                    <td>{{ $ts->title }}</td>
                                    <td>{{ $ts->session_start_time }}</td>
                                    <td>{{ $ts->session_end_time }}</td>
                                    <td>
                                        <button class="btn btn-sm training_id btn-outline-success" title="Show Attendance" data-attendance-id="{{ $ts->id }}"><i class="la la-person-booth"></i></button>
                                        <a href="{{ route('show_evaluation_summary') }}?training_session_id={{ $ts->id }}" class="btn btn-sm btn-outline-info" title="Evaluation Summary"><i class="la la-book"></i></a>
                                        <button class="btn btn-sm btn-outline-success edit_training_session" data-session-id="{{ $ts->id }}" title="Edit"><i class="la la-edit"></i></button>
                                    </td>
                                </tr>
                            @endforeach


                        </tbody>


                    </table>

                </div>

            </div>

        </div>


    </div>

    <div id="attendance-modal" class="modal">
        <div class="modal-content">
            <span id="attendance-modal-close" class="close">&times;</span>
            <div id="attendance-modal-content"></div>
        </div>
    </div>

    <div id="evaluation-summary-modal" class="modal">
        <div class="modal-content">
            <span id="attendance-modal-close" class="close">&times;</span>
            <div id="evaluation-modal-content"></div>
        </div>
    </div>

    <div id="editTrainingSession" class="modal">
        <div class="modal-content">
            <span id="attendance-modal-close" class="close">&times;</span>
            <div id="attendance-modal-content"></div>
        </div>
    </div>

@endsection


@section('page-css')
    <link href="{{ asset('assets/plugins/select2-4.0.3/css/select2.css') }}" rel="stylesheet" />
    <link rel="stylesheet" href="{{asset('assets/plugins/bootstrap-datepicker/css/bootstrap-datetimepicker.css')}}">
@endsection

@section('page-js')
    <script src="{{asset('assets/js/moment-with-locales.min.js')}}"></script>
    <script src="{{asset('assets/plugins/bootstrap-datepicker/js/bootstrap-datetimepicker.min.js')}}"></script>

    <script src="{{ asset('assets/plugins/select2-4.0.3/js/select2.min.js') }}"></script>
    <script src="{{ asset('assets/js/filemanager.js') }}"></script>
    <script>
        function displayCSVData(csvData) {
            const lines = csvData.split('\n');
            const table = document.getElementById('csvData');
            table.innerHTML = ''; // Clear previous data

            for (let i = 1; i < lines.length; i++) {
                const row = document.createElement('tr');
                const cells = lines[i].split(',');
                if(cells[0] == ""){
                    continue;
                }

                for (let j = 0; j < 2; j++) {
                    if(cells[j] != ""){
                        // Create an input element
                        const input = document.createElement('input');
                        if(j == 0){
                            input.name = 'email[]'; // Set the input's name attribute
                        }
                        if(j == 1){
                            input.name = 'hr_id[]'; // Set the input's name attribute
                        }

                        const cell = document.createElement('td'); // Use 'th' for table header row


                        // Set attributes for the input (e.g., type, name, id, value)
                        input.type = 'text'; // You can change the input type as needed (e.g., 'text', 'number', 'checkbox', etc.)
                        input.className = 'form-control'; // Set the input's name attribute
                        input.value = cells[j];

                        cell.appendChild(input);

                        // cell.textContent = cells[j];
                        row.appendChild(cell);

                    }

                }
                const tdCell = document.createElement('td');
                const delBtn = document.createElement('a');
                delBtn.className = "btn btn-danger text-light";
                delBtn.innerHTML = "<i class='la la-trash'></i>";

                // Add a click event listener to the delete button
                delBtn.addEventListener('click', function() {
                    // Remove the parent row when the button is clicked
                    row.remove();
                });
                tdCell.appendChild(delBtn);
                row.appendChild(tdCell);
                table.appendChild(row);
            }
        }

        function loadAndDisplayCSV() {

            const fileInput = document.getElementById('bulk_learners');
            const file = fileInput.files[0];

            if (file) {
                const reader = new FileReader();

                reader.onload = function (event) {
                    const csvData = event.target.result;
                    displayCSVData(csvData);
                };

                reader.readAsText(file);
            } else {
                alert("Please select a CSV file.");
            }
        }

        function exportTableToCSV(title) {
            const table = document.getElementById('myTable');
            const rows = table.querySelectorAll('tr');
            const csvData = [];

            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                const cols = row.querySelectorAll('td, th');
                const rowData = [];

                for (let j = 0; j < cols.length-1; j++) {
                    rowData.push(cols[j].textContent);
                }

                csvData.push(rowData.join(','));
            }

            const csvContent = 'data:text/csv;charset=utf-8,' + csvData.join('\n');
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement('a');
            link.setAttribute('href', encodedUri);
            link.setAttribute('download', 'attendance-detail'+title+'.csv');
            document.body.appendChild(link);
            link.click();
        }

        //document.getElementById('exportButton').addEventListener('click', exportTableToCSV);

        function download_template() {
            const csvData = [];

            csvData.push("email, hr_id");

            const csvContent = 'data:text/csv;charset=utf-8,' + csvData.join('\n');
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement('a');
            link.setAttribute('href', encodedUri);
            link.setAttribute('download', 'particpant_template.csv');
            document.body.appendChild(link);
            link.click();
        }

    </script>

    <script>
        $(function () {
            $('.date_picker2').datetimepicker({format: 'YYYY-MM-DD  HH:mm:ss'});
        });

        $(document).on('click', '.training_id', function(e) {
            //e.preventDefault();

            var $that = $(this);
            var trainingId = $that.attr('data-attendance-id');

            $.ajax({
                url : "{{ route('show_attendance_detail') }}?training_session_id=" + trainingId,
                type : 'GET',
                beforeSend: function () {
                    $('#attendance-modal').remove();
                    $that.find('.la').addClass('loader');
                },
                success: function (response) {
                    if (response.success){
                        $('body').append(response.html);
                        // sortable_options();

                        $('#attendance-modal').modal('show');
                    }
                },
                complete: function () {
                    $that.find('.la').removeClass('loader');
                }
            });
        });
        $(document).on('click', '.evaluation_summary', function(e) {
            //e.preventDefault();

            var $that = $(this);
            var trainingId = $that.attr('data-session-id');

            $.ajax({
                url : "{{ route('show_evaluation_summary') }}?training_session_id=" + trainingId,
                type : 'GET',
                beforeSend: function () {
                    $('#evaluation-summary-modal').remove();
                    $that.find('.la').addClass('loader');
                },
                success: function (response) {
                    if (response.success){
                        $('body').append(response.html);
                        // sortable_options();

                        $('#evaluation-summary-modal').modal('show');
                    }
                },
                complete: function () {
                    $that.find('.la').removeClass('loader');
                }
            });
        });

        $(document).on('click', '.changeAttendanceStatus', function(e) {
            var $that = $(this);

            var attendanceId = $that.attr('data-attendance-id');

            $.ajax({
                url : "{{ route('change_attendance_status') }}?training_attendance_id=" + attendanceId,
                type : 'GET',
                success: function (response) {
                    if (response.success){
                        // $('body').append(response.html);
                        // sortable_options();
                        if(response.status == 'pending'){
                            $('#status'+attendanceId).removeClass('text-success').text('Pending');
                            $that.addClass("btn-danger");
                            $that.removeClass("btn-success");
                        } else {
                            $('#status'+attendanceId).addClass('text-success').text('Attended');
                            $that.addClass("btn-success");
                            $that.removeClass("btn-danger");
                        }
                    }
                },
                complete: function () {
                    // $that.find('.la').removeClass('loader');
                }
            });
        });

        $(document).on('click', '.edit_training_session', function(e) {
            //e.preventDefault();

            var $that = $(this);
            var trainingId = $that.attr('data-session-id');

            console.log("test");
            $.ajax({
                url : "{{ route('edit-session-form') }}?training_session_id=" + trainingId,
                type : 'GET',
                beforeSend: function () {
                    $('#editTrainingSession').remove();
                    $that.find('.la').addClass('loader');
                },
                success: function (response) {
                    if (response.success){
                        $('body').append(response.html);
                        // sortable_options();

                        $('#editTrainingSession').modal('show');
                    }
                },
                complete: function () {
                    $that.find('.la').removeClass('loader');
                }
            });
        });



    </script>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <div class="modal " id="evaluation-summary-modal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Evaluation Detail</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <div class="modal-body">
                    {{--                <h2>Attendance for {{ $trainingSession->title }}</h2>--}}
                    <canvas id="myChart" width="400" height="200"></canvas>
                </div>

            </div>
        </div>
    </div>

    <script>
        // JavaScript code for creating the chart
        // ...
        var labels = ["Red", "Blue", "Yellow", "Green", "Purple"];
        var data = [12, 19, 3, 5, 2];
        // Ensure the chart code runs after the DOM is fully loaded
        document.addEventListener("DOMContentLoaded", function () {
            var ctx = document.getElementById("myChart").getContext("2d");

            var myChart = new Chart(ctx, {
                type: "bar", // Specifies the chart type (bar chart)
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: "My First Dataset",
                            data: data,
                            backgroundColor: [
                                "rgba(255, 99, 132, 0.2)",
                                "rgba(54, 162, 235, 0.2)",
                                "rgba(255, 206, 86, 0.2)",
                                "rgba(75, 192, 192, 0.2)",
                                "rgba(153, 102, 255, 0.2)",
                            ],
                            borderColor: [
                                "rgba(255, 99, 132, 1)",
                                "rgba(54, 162, 235, 1)",
                                "rgba(255, 206, 86, 1)",
                                "rgba(75, 192, 192, 1)",
                                "rgba(153, 102, 255, 1)",
                            ],
                            borderWidth: 1,
                        },
                    ],
                },
                options: {
                    scales: {
                        y: {
                            beginAtZero: true,
                        },
                    },
                },
            });
        });
    </script>
@endsection
