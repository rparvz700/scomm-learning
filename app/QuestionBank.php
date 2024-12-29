<?php

namespace App;

use Illuminate\Database\Eloquent\Model;

class QuestionBank extends Model
{
    protected $table = 'question_banks';
    protected $guarded = [];

    public function questions(){
        return $this->hasMany(Question::class, 'quiz_bank_id')->with('media')->orderBy('sort_order', 'asc');
    }

    public function attempts(){
        return $this->hasMany(Attempt::class, 'quiz_id');
    }

    public function option($key = null, $default = null){
        $options = null;
        if ($this->options){
            $options = json_decode($this->options, true);
        }
        if ($key){
            if (is_array($options) && array_get($options, $key)){
                return array_get($options, $key);
            }else{
                return $default;
            }
        }

        return $options;
    }

    public function getUrlAttribute(){
        return route('single_quiz', [$this->course_id, $this->id]);
    }

}
