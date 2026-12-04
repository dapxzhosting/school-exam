<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Exam extends Model { protected $guarded = []; protected $casts = ["start_at" => "datetime", "end_at" => "datetime", "shuffle" => "boolean"];
 function questions() { return $this->belongsToMany(Question::class, "exam_question"); }
 function subject() { return $this->belongsTo(Subject::class); }
 function sessions() { return $this->hasMany(ExamSession::class); } }
