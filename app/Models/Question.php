<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Question extends Model { protected $guarded = [];
 function options() { return $this->hasMany(QuestionOption::class); }
 function subject() { return $this->belongsTo(Subject::class); } }
