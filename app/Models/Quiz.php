<?php

namespace App\Models;

use App\Models\Concerns\HasUid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;

class Quiz extends Model
{
    use HasUid;

    protected $table = 'contents';

    protected $guarded = [];

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class, 'quiz_id')->with('media')->orderBy('question_bank_id', 'desc');
    }

    public function question_banks(): HasMany
    {
        return $this->hasMany(QuestionBank::class, 'quiz_id');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class, 'quiz_id');
    }

    public function option($key = null, $default = null)
    {
        $options = null;
        if ($this->options) {
            $options = json_decode($this->options, true);
        }
        if ($key) {
            if (is_array($options) && Arr::get($options, $key)) {
                return Arr::get($options, $key);
            } else {
                return $default;
            }
        }

        return $options;
    }

    public function getUrlAttribute()
    {
        return route('single_quiz', [Course::slugFor($this->course_id), $this->id]);
    }
}
