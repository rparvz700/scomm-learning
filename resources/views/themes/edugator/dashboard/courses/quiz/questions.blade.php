
@php
    $questions = $quiz->questions;

    $q = \App\Models\Quiz::find($quiz->id);
        //$questions = $quiz->questions;

        //dd($questions);

    /*echo "<pre>";
    print($questions);*/
    $badges = array("btn-info", "btn-success", "btn-primary", "btn-danger", "btn-secondary");
    $groupedObjects = collect($q->questions()->orderBy('question_bank_id', 'desc')->get())->groupBy('question_bank_id');
@endphp

@if($questions->count())

    @php $current_qb = ""; $prev_qb = ""; @endphp
    @foreach ($groupedObjects->except(null) as $questionBankId => $group)
        @php $current_qb = \App\Models\QuestionBank::find($questionBankId); @endphp
        <div class="mb-1 btn btn-round btn-sm {{ $badges[$current_qb->id % 5] }}" title="@if($current_qb->status) Selected for quiz |@endif  Click to expand/compress" data-toggle="collapse" data-target="#QuestionBank{{$questionBankId}}">{{ $current_qb?"$current_qb->question_bank_title": "" }} @if($current_qb->status)<span><i class="la la-check-circle"></i></span>@endif</div>
        <div id="QuestionBank{{$questionBankId}}" class="collapse">
        @foreach($group as $question)

            <div id="question-{{$question->id}}" class="quiz-question-item  input-group mb-3">
                <div class="input-group-prepend">
                    <a href="javascript:;" class="input-group-text question-sort"><i class="la la-sort"></i> </a>
                    <span class="input-group-text"><i class=" la la-question-{{$question->type}}"></i></span>

                    @if($question->image_id)
                        <span class="input-group-text p-0">
                            <img src="{{$question->image_url->thumbnail}}" class="quiz-question-item-image" />
                        </span>
                    @endif
                </div>

                <p class="bg-light border m-0 px-3 py-2 quiz-question-item-title">
                    <span class="question-title">{{$question->title}}</span>
                </p>
                <div class="input-group-append">
                    <a href="javascript:;" class="input-group-text question-edit" data-question-id="{{$question->id}}"><i class="la la-pencil-square"></i> </a>
                    <a href="javascript:;" class="input-group-text question-trash bg-danger text-white" data-question-id="{{$question->id}}"><i class="la la-trash"></i> </a>
                </div>

            </div>
        @endforeach
        </div>
    @endforeach
    @if ($groupedObjects->has(null))
        <div class="mb-1 btn btn-round btn-sm btn-dark text-center" data-toggle="collapse" data-target="#noQuestionBank">No Question Bank</div>
            <div id="noQuestionBank" class="collapse">
                @foreach($groupedObjects[null] as $question)

                    <div id="question-{{$question->id}}" class="quiz-question-item  input-group mb-3">
                        <div class="input-group-prepend">
                            <a href="javascript:;" class="input-group-text question-sort"><i class="la la-sort"></i> </a>
                            <span class="input-group-text"><i class=" la la-question-{{$question->type}}"></i></span>

                            @if($question->image_id)
                                <span class="input-group-text p-0">
                                <img src="{{$question->image_url->thumbnail}}" class="quiz-question-item-image" />
                            </span>
                            @endif
                        </div>

                        <p class="bg-light border m-0 px-3 py-2 quiz-question-item-title">
                            <span class="question-title">{{$question->title}}</span>
                        </p>
                        <div class="input-group-append">
                            <a href="javascript:;" class="input-group-text question-edit" data-question-id="{{$question->id}}"><i class="la la-pencil-square"></i> </a>
                            <a href="javascript:;" class="input-group-text question-trash bg-danger text-white" data-question-id="{{$question->id}}"><i class="la la-trash"></i> </a>
                        </div>

                    </div>
                @endforeach
            </div>

    @endif

@endif
