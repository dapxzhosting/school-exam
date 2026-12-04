<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ExamSession extends Model {
    protected $guarded = [];
    protected $casts = ['started_at' => 'datetime', 'finished_at' => 'datetime'];
    function exam() { return $this->belongsTo(Exam::class); }
    function user() { return $this->belongsTo(\App\Models\User::class); }
    function answers() { return $this->hasMany(Answer::class); }
    // Batas waktu dihitung di server. Tambahan waktu dari guru (extra_minutes) ikut menggeser batas.
    function deadline() {
        $x = (int) $this->extra_minutes;
        $d = $this->started_at->copy()->addMinutes($this->exam->duration + $x);
        $cap = $this->exam->end_at->copy()->addMinutes($x);
        return $d->gt($cap) ? $cap : $d;
    }
    function expired() { return now()->gte($this->deadline()); }
    function finish() {
        if ($this->finished_at) return;
        $total = 0;
        foreach ($this->answers()->with(['option', 'question'])->get() as $a) {
            if ($a->question->type === 'mcq') { $a->score = ($a->option && $a->option->is_correct) ? $a->question->points : 0; $a->save(); $total += $a->score; }
        }
        $this->update(['finished_at' => now(), 'score' => $total]);
    }
}
