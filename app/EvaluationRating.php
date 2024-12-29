<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class EvaluationRating extends Model
{
    protected $guarded = [];
    protected $table = 'evaluation_rating_table';
//    protected $fillable = ['training_session_id', 'user_id'];

    /*public function attendee(){
        return $this->belongsTo(User::class, 'user_id');
    }

    public function training_session(){
        return $this->belongsTo(TraininTrainingEvaluation.phpgSession::class, 'training_session_id');
    }*/

    public function store_rating($evaluation_id = null, $user_id){
        if ( ! $evaluation_id){
            return false;
        }

        $is_stored = EvaluationRating::whereEvalutationId($evaluation_id)->whereUserId($user_id)->first();

        if ($is_stored){
            return $is_stored;
        }
        $data = [
            'user_id'               => $user_id,
            'evaluation_id'   => $evaluation_id,
            'completed_at'          => Carbon::now()->toDateTimeString(),
        ];
        return Complete::create($data);
    }

    public function is_completed_course($course_id){
        $is_completed = Complete::whereCompletedCourseId($course_id)->whereUserId($this->id)->first();
        return $is_completed;
    }

    public function get_option($key = null, $default = null){
        if ($this->rating){
            $options = (array) json_decode($this->rating, true);
            $value = get_from_array($key, $options);

            if ($value){
                return $value;
            }
        }
        return $default;
    }

    public function update_option($key = null, $value = ''){
        if ($key){
            $options = (array) json_decode($this->rating, true);
            $options[$key] = $value;
            $this->update(['rating' => $options]);
        }
    }
}
