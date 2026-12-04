<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Answer extends Model { protected $guarded = [];
 function option() { return $this->belongsTo(QuestionOption::class, "option_id"); }
 function question() { return $this->belongsTo(Question::class); } }
