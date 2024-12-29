<?php

namespace App;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class TrainingEvaluation extends Model
{
    protected $guarded = [];
    protected $table = 'evaluation_table';
//    protected $fillable = ['training_session_id', 'user_id'];

    /*public function attendee(){
        return $this->belongsTo(User::class, 'user_id');
    }

    public function training_session(){
        return $this->belongsTo(TraininTrainingEvaluation.phpgSession::class, 'training_session_id');
    }*/
}
