<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attempt extends Model
{
    protected $guarded = [];

    protected $casts = [
        'ended_at' => 'datetime',
        'reviewed_at' => 'datetime',
        'last_question_submitted_at' => 'datetime',
    ];

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class)->with('question');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function quiz(): BelongsTo
    {
        return $this->belongsTo(Content::class, 'quiz_id');
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    public function getStatusHtmlAttribute()
    {
        $statusClass = '';
        $iclass = '';
        switch ($this->status) {
            case 'started':
                $statusClass .= 'dark';
                $iclass = 'clock-o';
                break;
            case 'in_review':
                $statusClass .= 'warning';
                $iclass = 'hourglass';
                break;
            case 'finished':
                $statusClass .= 'success';
                $iclass = 'check-circle';
                break;
        }

        $html = "<span class='badge payment-status-{$this->status} badge-{$statusClass}'> <i class='la la-{$iclass}'></i> {$this->status}</span>";

        return $html;

    }

    public function save_and_sync($data = [])
    {
        if (is_array($data) && count($data)) {
            $this->update($data);
        } else {
            $this->save();
        }

        $q_score = $this->answers->sum('q_score');
        $r_score = $this->answers->sum('r_score');

        $earned_percent = 0;
        if ($r_score > 0) {
            $earned_percent = (100 * $r_score) / $q_score;
        }

        $passing_percent = (int) $this->quiz->option('passing_score');

        $passed = $earned_percent >= $passing_percent ? 1 : 0;

        $this->earned_scores = $r_score;
        $this->earned_percent = $earned_percent;
        $this->passed = (bool) $passed;
        $this->save();

        $content = Content::find($this->quiz_id);
        complete_content($content, $this->user);

        return $this;
    }

    /** When a learner may see the correct answers: set per quiz in the quiz builder. */
    public const SHOW_ANSWERS = ['never', 'after_each', 'after_finish', 'after_pass_or_last'];

    /** Whether this finished attempt may show the correct answers to its learner. */
    public function revealsAnswers(): bool
    {
        $quiz = Content::find($this->quiz_id);
        if ($this->status !== 'finished' || ! $quiz) {
            return false;
        }

        return match ((string) $quiz->option('show_answers', 'never')) {
            'after_each', 'after_finish' => true,
            'after_pass_or_last' => $this->passed
                || static::where('user_id', $this->user_id)->where('quiz_id', $this->quiz_id)->count() >= max(1, (int) $quiz->option('max_attempts', 1)),
            default => false,
        };
    }

    public function get_time_limit()
    {
        $time_limit = (int) $this->quiz->option('time_limit');

        return $time_limit;
    }
}
