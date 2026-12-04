<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
class PortalLoginController extends Controller {
    private function home() {
        return auth()->user()->role === 'student' ? route('siswa.index') : route('guru.ujian');
    }
    // "/" -> login siswa (pakai NIS)
    function siswaForm() {
        return Auth::check() ? redirect($this->home()) : view('exam.auth.siswa');
    }
    function siswa(Request $r) {
        $c = $r->validate(['nis' => 'required|string', 'password' => 'required|string']);
        if (!Auth::attempt(['nis' => trim($c['nis']), 'password' => $c['password'], 'role' => 'student'], $r->boolean('remember'))) {
            throw ValidationException::withMessages(['nis' => 'NIS atau password salah.']);
        }
        $r->session()->regenerate();
        return redirect()->route('siswa.index');
    }
    // "/guru" -> login guru/admin (pakai email)
    function guruForm() {
        return Auth::check() && auth()->user()->role !== 'student' ? redirect($this->home()) : view('exam.auth.guru');
    }
    function guru(Request $r) {
        $c = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        $ok = Auth::attempt($c, $r->boolean('remember'));
        if ($ok && auth()->user()->role === 'student') { Auth::logout(); $ok = false; } // siswa tidak boleh lewat pintu guru
        if (!$ok) throw ValidationException::withMessages(['email' => 'Email atau password salah.']);
        $r->session()->regenerate();
        return redirect()->route('guru.ujian');
    }
}
