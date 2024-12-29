@extends(theme('dashboard.layout'))


@section('content')

    @include(theme('dashboard.courses.course_nav'))

    <div class="card">
        <div class="card-body">

            <form action="" method="post">
                @csrf

                @php do_action('course_information_before_form_fields', $course); @endphp


                <div class="form-group {{ $errors->has('title') ? ' has-error' : '' }}">
                    <label for="title">{{__t('title')}}</label>

                    <div class="input-group mb-3">
                        <input type="text" name="title" class="form-control" id="title" placeholder="{{__t('course_title_eg')}}" value="{{$course->title}}" data-maxlength="120" >
                        <div class="input-group-append">
                            <span class="input-group-text">{{120-strlen($course->title)}}</span>
                        </div>
                    </div>

                    @if ($errors->has('title'))
                        <span class="invalid-feedback"><strong>{{ $errors->first('title') }}</strong></span>
                    @endif
                </div>
                <div class="form-group {{ $errors->has('short_description') ? ' has-error' : '' }}">
                    <label for="short_description">{{__t('short_description')}}</label>

                    <div class="input-group">
                        <textarea name="short_description" id="short_description" class="form-control" placeholder="{{__t('course_short_desc_eg')}}"  data-maxlength="220">{{$course->short_description}}</textarea>
                        <div class="input-group-append">
                            <span class="input-group-text">{{220-strlen($course->short_description)}}</span>
                        </div>
                    </div>

                    @if ($errors->has('short_description'))
                        <span class="invalid-feedback"><strong>{{ $errors->first('short_description') }}</strong></span>
                    @endif
                </div>

                <div class="form-group {{ $errors->has('description') ? ' has-error' : '' }}">
                    <label for="description">{{__t('description')}}</label>
                    <textarea name="description" id="description" class="form-control ckeditor" rows="7">{{$course->description}}</textarea>

                    @if ($errors->has('description'))
                        <span class="invalid-feedback"><strong>{{ $errors->first('description') }}</strong></span>
                    @endif
                </div>

                <div class="row">
                    <div class="col">
                        <div class="form-group">
                            <label for="benefits">{{__t('what_learn_text')}}</label>
                            <textarea name="benefits" id="benefits" class="form-control" rows="5">{{$course->benefits}}</textarea>
                            <small id="befitsHelp" class="form-text text-muted">{{__t('benefits_desc')}}</small>
                        </div>
                    </div>
                    <div class="col">
                        <div class="form-group">
                            <label for="requirements">{{__t('requirements')}}</label>
                            <textarea name="requirements" id="requirements" class="form-control" rows="5">{{$course->requirements}}</textarea>
                            <small id="requirementsHelp" class="form-text text-muted">{{__t('requirements_desc')}}</small>
                        </div>
                    </div>

                </div>

                <div class="form-row my-5">
                    <div class="col">
                        <div class="form-group">
                            <label for="requirements">{{__t('course_thumbnail')}}</label>
                            {!! image_upload_form('thumbnail_id', $course->thumbnail_id, [750,422]) !!}
                            <small class="form-text text-muted"> {{__t('course_img_guide')}}</small>
                        </div>
                    </div>


                    <div class="col">


                        <div class="form-group">
                            <p for="level" class="mr-4">{{__t('course_level')}}</p>
                            <select name="level" class="form-control">
                                @foreach(course_levels() as $key => $level)
                                    <option value="{{$key}}" {{selected($course->level, $key)}}>{{$level}}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="mb-3">{{__t('category')}}</label>

                            @if($categories->count())
                                <select name="category_id" id="course_category" class="form-control select2">
                                    <option value="">{{__t('select_category')}}</option>
                                    @foreach($categories as $category)
                                        <optgroup label="{{$category->category_name}}">
                                            @if($category->sub_categories->count())
                                                @foreach($category->sub_categories as $sub_category)
                                                    <option value="{{$sub_category->id}}" {{selected($course->second_category_id, $sub_category->id )}} >{{$sub_category->category_name}}</option>
                                                @endforeach
                                            @endif
                                        </optgroup>
                                    @endforeach
                                </select>
                            @endif
                        </div>


                        <div class="form-group {{ $errors->has('topic_id') ? ' has-error' : '' }}">
                            <label class="mb-3">{{__t('topic')}} <span class="show-loader"></span> </label>

                            @if($categories->count())
                                <select name="topic_id" id="course_topic" class="form-control select2">
                                    <option value="">{{__t('select_topic')}}</option>
                                    @foreach($topics as $topic)
                                        <option value="{{$topic->id}}" {{selected($topic->id, $course->category_id)}}>{{$topic->category_name}}</option>
                                    @endforeach
                                </select>
                            @endif
                            @if ($errors->has('topic_id'))
                                <span class="invalid-feedback"><strong>{{ $errors->first('topic_id') }}</strong></span>
                            @endif
                        </div>

                    </div>
                </div>


                <div class="lecture-video-upload-wrap mb-5">
                    @php
                        $video_source = $course->video_info('source');
                    @endphp

                    <label>{{__t('intro_video')}}</label>

                    <select name="video[source]" class="lecture_video_source form-control mb-2">
                        <option value="-1">Select Video Source</option>
                        <option value="html5" {{selected($video_source, 'html5')}} >HTML5 (mp4)</option>
                        <option value="external_url" {{selected($video_source, 'external_url')}}>External URL</option>
                        <option value="youtube" {{selected($video_source, 'youtube')}}>YouTube</option>
                        <option value="vimeo" {{selected($video_source, 'vimeo')}}>Vimeo</option>
                        <option value="embedded" {{selected($video_source, 'embedded')}}>Embedded</option>
                    </select>

                    <p class="video-file-type-desc">
                        <small class="text-muted">Select your preferred video type. (.mp4, YouTube, Vimeo etc.) </small>
                    </p>

                    <div class="video-source-input-wrap mb-5" style="display: {{$video_source? 'block' : 'none'}};">

                        <div class="video-source-item video_source_wrap_html5 border bg-white p-4" style="display: {{$video_source == 'html5'? 'block' : 'none'}};">

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="video-upload-wrap text-center">
                                        <i class="la la-cloud-upload text-muted"></i>
                                        <h5>{{__t('upload_video')}}</h5>
                                        <p class="mb-2">File Format:  .mp4</p>
                                        {!! media_upload_form('video[html5_video_id]', __t('upload_video'), null, $course->video_info('html5_video_id')) !!}
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="video-poster-upload-wrap text-center">
                                        <i class="la la-image text-muted"></i>
                                        <h5>{{__t('video_poster')}}</h5>
                                        <small class="text-muted mb-3 d-block">Size: 700x430 pixels. Supports: jpg,jpeg, or png</small>

                                        {!! image_upload_form('video[html5_video_poster_id]', $course->video_info('html5_video_poster_id')) !!}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="video-source-item video_source_wrap_external_url" style="display: {{$video_source == 'external_url'? 'block' : 'none'}};">
                            <input type="text" name="video[source_external_url]" class="form-control" value="{{$course->video_info('source_external_url')}}" placeholder="External Video URL">
                        </div>
                        <div class="video-source-item video_source_wrap_youtube" style="display: {{$video_source == 'youtube'? 'block' : 'none'}};">
                            <input type="text" name="video[source_youtube]" class="form-control" value="{{$course->video_info('source_youtube')}}" placeholder="YouTube Video URL">
                        </div>
                        <div class="video-source-item video_source_wrap_vimeo" style="display: {{$video_source == 'vimeo'? 'block' : 'none'}};">
                            <input type="text" name="video[source_vimeo]" class="form-control" value="{{$course->video_info('source_vimeo')}}" placeholder="Vimeo Video URL">
                        </div>
                        <div class="video-source-item video_source_wrap_embedded" style="display: {{$video_source == 'embedded'? 'block' : 'none'}};">
                            <textarea name="video[source_embedded]" class="form-control" placeholder="Place your embedded code here">{!! $course->video_info('source_embedded') !!}</textarea>
                        </div>
                    </div>
                </div>


                <div class="mb-5">
                    <div class="form-group col-md-5">
                        <label>{{__t('Est. Completion Date')}}</label>
                        <input type="text" class="form-control date_picker" name="est_completion_date" value="{{$course->est_completion_date}}" >

                        <p class="text-muted mb-0"><small>Estimated completion date</small></p>
                    </div>
                </div>

                <label>{{__t('Select Company name')}}</label>

                <select name="company" class="lecture_video_source form-control mb-3">
                    <option value="all" {{selected($course->company, 'all')}} >All</option>
                    <option value="scomm" {{selected($course->company, 'scomm')}} >SComm</option>
                    <option value="stl" {{selected($course->company, 'stl')}}>Summit Towers</option>
                </select>

                <div class="form-group">
                    <label for="short_description">{{__t('Bulk User Enrollment')}}</label>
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

                @php do_action('course_information_after_form_fields', $course); @endphp

                <button type="submit" class="btn btn-warning" name="save" value="save"> <i class="la la-save"></i> {{__t('save')}}</button>
                <button type="submit" class="btn btn-warning"  name="save" value="save_next"> <i class="la la-save"></i> {{__t('save_next')}}</button>
            </form>


        </div>
    </div>

@endsection

@section('page-css')
    <link href="{{ asset('assets/plugins/select2-4.0.3/css/select2.css') }}" rel="stylesheet" />
    <link rel="stylesheet" href="{{asset('assets/plugins/bootstrap-datepicker/css/bootstrap-datetimepicker.css')}}">
@endsection

@section('page-js')
    <script src="{{ asset('assets/plugins/select2-4.0.3/js/select2.min.js') }}"></script>

    <script src="{{ asset('assets/js/filemanager.js') }}"></script>
    <script src="{{ asset('assets/plugins/ckeditor/ckeditor.js') }}"></script>
    <script src="{{ asset('assets/plugins/ckeditor/adapters/jquery.js') }}"></script>

    <script>
        //CKEDITOR.replace( 'description' );
    </script>

    <script src="{{asset('assets/js/moment-with-locales.min.js')}}"></script>
    <script src="{{asset('assets/plugins/bootstrap-datepicker/js/bootstrap-datetimepicker.min.js')}}"></script>
    <script>
        $(function () {
            $('.date_picker').datetimepicker({format: 'YYYY-MM-DD'});
        });
    </script>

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
@endsection

