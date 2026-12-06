<?php
namespace App\Http\Controllers;
use App\Models\ExamSession;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
// Penjaga ujian sisi siswa: deteksi refresh/tab ganda, dan pelanggaran yang tertunda karena koneksi putus.
// Semua pelanggaran tetap masuk ke tabel `violations` dengan batas yang sama (ExamExtraController::MAX_VIOLATIONS).
class ExamGuardController extends Controller {
    const TYPES = ['pindah_tab', 'keluar_jendela', 'frame_pause', 'keluar_fullscreen', 'refresh_halaman'];

    private function own(ExamSession $s) { abort_unless($s->user_id === auth()->id(), 403); }
    private function token(Request $r): string {
        $t = substr(preg_replace('/[^A-Za-z0-9\-]/', '', (string) $r->input('token')), 0, 40);
        abort_if($t === '', 422, 'Token halaman kosong.');
        return $t;
    }
    private function count(ExamSession $s): int { return DB::table('violations')->where('exam_session_id', $s->id)->count(); }
    private function record(ExamSession $s, string $type, ?Carbon $at = null): void {
        // Waktu dari perangkat hanya dipercaya bila masuk akal (setelah ujian dimulai dan belum di masa depan).
        $when = ($at && $at->between($s->started_at, now())) ? $at->copy()->setTimezone(config('app.timezone')) : now();
        DB::table('violations')->insert(['exam_session_id' => $s->id, 'type' => in_array($type, self::TYPES, true) ? $type : 'lainnya', 'created_at' => $when]);
    }
    private function settle(ExamSession $s, bool $violated = false): array {
        $n = $this->count($s);
        if ($n >= ExamExtraController::MAX_VIOLATIONS && !$s->finished_at) $s->finish();
        return ['count' => $n, 'max' => ExamExtraController::MAX_VIOLATIONS, 'finished' => (bool) $s->fresh()->finished_at, 'violated' => $violated];
    }

    // Dipanggil setiap halaman ujian dibuka. Token berbeda dari sebelumnya = halaman dimuat ulang / dibuka ulang.
    function init(Request $r, ExamSession $session) {
        $this->own($session);
        $token = $this->token($r);
        if ($session->finished_at) return $this->settle($session);
        $violated = false;
        DB::transaction(function () use ($session, $token, &$violated) {
            $s = ExamSession::whereKey($session->id)->lockForUpdate()->first();
            if ($s->page_token && $s->page_token !== $token) { $this->record($s, 'refresh_halaman'); $violated = true; }
            $s->update(['page_token' => $token, 'last_seen_at' => now()]);
        });
        return $this->settle($session->fresh(), $violated);
    }
    // Detak berkala: halaman lama yang ditinggalkan (karena tab baru dibuka) diberi tanda "stale".
    function beat(Request $r, ExamSession $session) {
        $this->own($session);
        $token = $this->token($r);
        $out = ['stale' => !$session->finished_at && $session->page_token && $session->page_token !== $token, 'finished' => (bool) $session->finished_at, 'announcements' => [], 'left' => null];
        if ($session->finished_at) return $out;
        $session->update(['last_seen_at' => now()]);
        $out['left'] = max(0, (int) now()->diffInSeconds($session->deadline(), false));
        // Pengumuman guru yang dibuat setelah siswa memulai ujian dan belum pernah ia lihat (since = id terakhir yang sudah dilihat).
        $out['announcements'] = DB::table('exam_announcements')->where('exam_id', $session->exam_id)->where('id', '>', (int) $r->input('since', 0))
            ->where('created_at', '>=', $session->started_at)->orderBy('id')->limit(5)->get(['id', 'body'])->all();
        return $out;
    }
    // Pelanggaran yang gagal terkirim karena koneksi putus, dikirim ulang bersama waktu kejadiannya.
    function flush(Request $r, ExamSession $session) {
        $this->own($session);
        if ($session->finished_at) return $this->settle($session);
        $d = $r->validate(['events' => 'required|array|max:20', 'events.*.type' => 'required|string|max:30', 'events.*.at' => 'nullable|date']);
        foreach ($d['events'] as $e) {
            if ($this->count($session) >= ExamExtraController::MAX_VIOLATIONS) break;
            try { $at = !empty($e['at']) ? Carbon::parse($e['at']) : null; } catch (\Throwable) { $at = null; }
            $this->record($session, $e['type'], $at);
        }
        return $this->settle($session->fresh(), true);
    }
}
