<style>
    @media (min-width: 992px){
        .modal-lg, .modal-xl {
            max-width: 75% !important;
        }
    }
</style>
<div class="modal " id="attendance-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-info text-light">
                <h4 class="modal-title" id="exampleModalLabel">Attendance Detail: {{ $trainingSession->title }}</h4>
                <button type="button" class="close btn btn-outline-light" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">
                <button title="Download as csv" class="btn btn-success btn-sm" onclick="exportTableToCSV('{{ $trainingSession->title }}')">Export <i class="la la-download"></i></button>
                <table class="table table-responsive" id="myTable">
                    <thead>
                    <tr>
                        <th>Emp ID</th>
                        <th>Name</th>
                        <th>Designation</th>
                        <th>Department</th>
                        <th>Job Location</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($attendance as $entry)
                        @php
                            $hr_info = $entry->attendee->employee_info;
                        @endphp
                        <tr>
                            <td>{{ $hr_info ? $hr_info->hr_id : "" }}</td>
                            <td>{{ $entry->attendee->name }}</td>
                            <td>{{ $hr_info ? $hr_info->designation : "" }}</td>
                            <td>{{ $hr_info ? $hr_info->department : "" }}</td>
                            <td>{{ $hr_info ? $hr_info->job_location : "" }}</td>
                            <td>{{ $hr_info ? $hr_info->phone : "" }}</td>
                            <td>{{ $entry->attendee->email }}</td>
                            <td id="status{{ $entry->id }}" class="{{$entry->status == 'success'? 'text-success':''}} status">{{$entry->status == 'success'? 'Attended':'Pending'}}</td>
                            <td><button class="btn btn-sm {{$entry->status == 'success'? 'btn-success':'btn-danger'}}  changeAttendanceStatus" title="{{$entry->status == 'success'? 'Mark as Un-Attended':'Mark as Attended'}}" data-attendance-id="{{ $entry->id }}"><i class="la la-check-circle"></i></button></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>

        </div>
    </div>
</div>

