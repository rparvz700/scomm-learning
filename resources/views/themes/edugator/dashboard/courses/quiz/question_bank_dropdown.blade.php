
@php
    $question_banks = question_banks($quiz->id);
@endphp


        <div class="d-flex align-items-start">
            @if($question_banks->count())
            <select id="question-bank" name="question_banks[]" class="selectpicker" multiple data-live-search="true">
                @foreach($question_banks as $qb)
                    <option value="{{ $qb->id }}" {{ $qb->status == 1 ? "selected": "" }}>{{ $qb->question_bank_title }}</option>
                @endforeach
            </select>

            @endif
            <button type="button" id="showAddQuestionBankModal" class="btn btn-success btn-sm ml-2" title="Add Question Bank">
                <i class="la la-plus-square"></i>
            </button>
        </div>


