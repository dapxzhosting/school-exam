<?php
namespace App\Http\Controllers;
use App\Models\{Major, User};
class SchoolController extends Controller {
    function index() {
        return view('exam.teacher.classes', [
            'majors' => Major::with('classes')->orderBy('code')->get(),
            'students' => User::where('role', 'student')->orderBy('nis')->get(['id', 'name', 'nis', 'class_id'])->groupBy('class_id'),
        ]);
    }
}
