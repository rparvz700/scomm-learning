<style>
    .rating {
        display: flex;
        flex-direction: row-reverse; /* Reverse the order for RTL */
        justify-content: space-between;
        align-items: center;
    }

    .rating label {
        position: relative;
        cursor: pointer;
        font-size: 14px; /* Reduce the font size to make the stars smaller */
    }

    .ratting_box {
        position: unset !important;
        top: 108%;
        left: 50%;
        width: 14px; /* Adjust the width to make the stars smaller */
        height: 14px; /* Adjust the height to make the stars smaller */
        margin: 0px 45px 0 0 !important;
        opacity: 0.4;
        transform: translateX(-50%);
        cursor: pointer;
    }

    /* Display the value on top of the stars */
    .rating label span {
        position: absolute;
        top: -30px; /* Adjust as needed */
        transform: translateX(-50%);
    }

    .flex-container {
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .flex-container2 {
        display: flex;
        /*justify-content: space-between;*/
    }
    .flex-item {
        flex: 1;
        margin: 5px;
        padding: 5px;
        /*border: 1px solid #ccc;*/
    }
    .flex-item-80 {
        flex: 0 0 70%; /* 80% width, don't grow or shrink */
    }
    input[type=radio] {
        position: relative;
        top: 108%;
        left: 0;
        width: 18px;
        height: 18px;
        margin: 0 -169px 0 0 !important;
        opacity: 0.4;
        transform: translateX(-83px);
        cursor: pointer;
    }
    .modal-content {
        width: 90% !important;
    }
</style>

<div class="modal " id="editTrainingSession" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-light">
                <h3>Edit : {{ $trainingSession->title }}</h3>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">

                <form method="post" action="{{ route('update_training_session') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="session_id" value="{{ $trainingSession->id }}">

                    <div class="form-group {{ $errors->has('title') ? ' has-error' : '' }}">
                        <label for="title">{{__t('title')}}</label>
                        <div class="input-group mb-3">
                            <input type="text" name="title" class="form-control" id="title" placeholder="{{__t('Training session title here')}}" value="{{ $trainingSession->title }}" data-maxlength="120" >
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
                            <textarea name="short_description" id="short_description" class="form-control" placeholder="{{__t('course_short_desc_eg')}}" data-maxlength="220">{{ $trainingSession->short_description }}</textarea>
                            <div class="input-group-append">
                                <span class="input-group-text">220</span>
                            </div>
                        </div>
                    </div>


                    {{--<div class="form-row my-3">
                        <div class="col">
                            <div class="form-group">
                                <label for="requirements">{{__t('Session Thumbnail')}}</label>
                                {!! image_upload_form('thumbnail_id', null, [750,422]) !!}
                                <small class="form-text text-muted"> {{__t('session_img_guide')}}</small>
                            </div>
                        </div>
                    </div>--}}




                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group {{ $errors->has('session_start_time') ? ' has-error' : '' }}">
                                <label for="session_start_time">{{__t('Session Start time')}}</label>
                                <div class="input-group mb-3">
                                    <input type="datetime-local" class="form-control" format="DD/MM/YYYY, hh:mm:ss" value="{{ $trainingSession->session_start_time }}" name="session_start_time">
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
                                    <input type="datetime-local" class="form-control" format="DD/MM/YYYY, hh:mm:ss" value="{{ $trainingSession->session_end_time }}" name="session_end_time">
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
                        <div class="input-group">
                            <input type="file" name="bulk_learners" id="edit_bulk_learners" class="form-control" />

                            <a onclick="loadAndDisplayCSVToEdit()" class="btn btn-success text-light">Upload</a>

                        </div>
                    </div>
                    <a title="Download as csv" class="btn btn-outline-success btn-sm" onclick="exportTableToCSVToEdit('{{ $trainingSession->title }}')">Export <i class="la la-download"></i></a>
                    <br>
                    <div class="form-group">
                        <table id="csvData2" class="table table-striped table-bordered">
                            <!-- CSV data will be displayed here -->
                            @foreach($trainingSession->attendance as $participant)
                                <tr>
                                    <td>
                                        <input type="text" value="{{ $participant->attendee->email }}" class="form-control" name="email[]">
                                    </td>
                                    <td>
                                        <input type="text" value="{{ $participant->attendee->emp_id }}" class="form-control" name="hr_id[]">
                                    </td>
                                </tr>
                            @endforeach
                        </table>
                    </div>

                    <button type="submit" class="btn btn-outline-info"> <i class="la la-save"></i> {{__t('Update Training')}}</button>
                </form>
            </div>

        </div>
    </div>
</div>
<script>
    function displayCSVDataToEdit(csvData) {
        const lines = csvData.split('\n');
        const table = document.getElementById('csvData2');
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

    function loadAndDisplayCSVToEdit() {

        const fileInput = document.getElementById('edit_bulk_learners');
        const file = fileInput.files[0];

        if (file) {
            const reader = new FileReader();

            reader.onload = function (event) {
                const csvData = event.target.result;
                displayCSVDataToEdit(csvData);
            };

            reader.readAsText(file);
        } else {
            alert("Please select a CSV file.");
        }
    }

    function exportTableToCSVToEdit(title) {
        const table = document.getElementById('csvData2');
        const rows = table.querySelectorAll('tr');
        const csvData = [];

        csvData.push("email, hr_id");

        for (let i = 0; i < rows.length; i++) {
            const row = rows[i];
            const cols = row.querySelectorAll('td, th');
            const rowData = [];

            for (let j = 0; j < cols.length; j++) {
                const inputElement = cols[j].querySelector('input');
                if (inputElement) {
                    rowData.push(inputElement.value);
                } else {
                    // Handle the case where there is no input element in the cell
                    rowData.push(cols[j].textContent);
                }
                // rowData.push(cols[j].querySelector('input').value);
            }

            csvData.push(rowData.join(','));
        }

        const csvContent = 'data:text/csv;charset=utf-8,' + csvData.join('\n');
        const encodedUri = encodeURI(csvContent);
        const link = document.createElement('a');
        link.setAttribute('href', encodedUri);
        link.setAttribute('download', 'particpants'+title+'.csv');
        document.body.appendChild(link);
        link.click();
    }

    //document.getElementById('exportButton').addEventListener('click', exportTableToCSV);

</script>

