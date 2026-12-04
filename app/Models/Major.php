<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Major extends Model {
    protected $guarded = [];
    function classes() { return $this->hasMany(SchoolClass::class, 'major_id')->orderBy('grade'); }
}
