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

<div class="modal " id="evaluation-form-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h2>Evaluation for : {{ $trainingSession->title }}</h2>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <div class="modal-body">

                <form method="post" action="{{ route('store_evaluation_form') }}" enctype="multipart/form-data">
                    @csrf


                    <input type="hidden" name="session_id" value="{{ $trainingSession->id }}">

                    @if( $evaluationData->count())
                        @foreach($evaluationData as $e)

                            <div class="form-group {{ $errors->has('title') ? ' has-error' : '' }}  mb-3 bg-light-success p-2">
                                <h4>{{ $e->title }}</h4>
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="flex-container">
                                            <div class="flex-item">
                                                <label><b>{{ $e->left_text }}</b></label>
                                            </div>
                                            <div class="flex-item flex-item-80 flex-container2 text-center">
                                                @for($i = 0; $i < $e->radio_box_count; $i++)
                                                    <div class="flex-item text-center"> <!-- Add Bootstrap 3 utility class for center alignment -->
                                                        <div class="d-flex flex-column align-items-center text-center"> <!-- Add a flex container for vertical alignment -->
                                                            <label for="star{{$i}}">
                                                                <span>{{ $i+1 }}</span>
                                                            </label>
                                                            <input type="radio" name="rating{{ $e->id }}" id="star{{$i}}" value="{{ $i+1 }}">
                                                        </div>
                                                    </div>
                                                @endfor
                                            </div>
                                            <div class="flex-item">
                                                <label><b>{{ $e->right_text }}</b></label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                            </div>

                        @endforeach
                    @endif

                    <div class="form-group">
                        <label for="optional_feedback">{{__t('Any other feedback [optional]')}}</label>
                        <div class="input-group">
                            <textarea name="optional_feedback" id="optional_feedback" class="form-control" placeholder="{{__t('Optional Feedback')}}" data-maxlength="220"></textarea>
                            <div class="input-group-append">
                                <span class="input-group-text">220</span>
                            </div>
                        </div>
                    </div>


                    <button type="submit" class="btn btn-info text-center"> <i class="la la-save"></i> {{__t('Submit')}}</button>
                </form>
            </div>

        </div>
    </div>
</div>

