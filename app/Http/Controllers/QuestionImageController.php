<?php
namespace App\Http\Controllers;
use App\Models\{ExamSession, Question};
use Illuminate\Http\{Request, UploadedFile};
use Illuminate\Support\Facades\DB;
// Gambar soal disimpan di database (base64) supaya aman di Railway (filesystem container tidak persisten).
class QuestionImageController extends Controller {
    const MIMES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif']; // SVG sengaja tidak diizinkan (risiko XSS)
    const RULE = 'file|mimes:jpg,jpeg,png,webp,gif|max:1024';
    const MESSAGES = ['image.max' => 'Ukuran gambar maksimal 1 MB.', 'image.mimes' => 'Gambar harus berformat JPG, PNG, WEBP, atau GIF.', 'image.uploaded' => 'Gambar gagal diunggah (maksimal 1 MB).'];

    static function save(Question $q, UploadedFile $f): void {
        $mime = (string) $f->getMimeType();
        abort_unless(in_array($mime, self::MIMES, true), 422, 'Format gambar tidak didukung.');
        DB::transaction(function () use ($q, $f, $mime) {
            DB::table('question_images')->updateOrInsert(['question_id' => $q->id], ['data' => base64_encode(file_get_contents($f->getRealPath())), 'created_at' => now(), 'updated_at' => now()]);
            $q->update(['image_mime' => $mime]);
        });
    }
    private function mayEdit(Question $q) { abort_unless($q->user_id === auth()->id() || auth()->user()->role === 'admin', 403, 'Soal ini milik guru lain.'); }

    function show(Question $question) {
        $u = auth()->user();
        if ($u->role === 'student') { // siswa hanya boleh melihat gambar soal dari ujian yang ia ikuti
            abort_unless(ExamSession::where('user_id', $u->id)->whereHas('exam.questions', fn ($q) => $q->whereKey($question->id))->exists(), 403);
        }
        $data = DB::table('question_images')->where('question_id', $question->id)->value('data');
        abort_unless($data && in_array($question->image_mime, self::MIMES, true), 404);
        return response(base64_decode($data), 200, ['Content-Type' => $question->image_mime, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, max-age=86400']);
    }
    function store(Request $r, Question $question) {
        $this->mayEdit($question);
        $r->validate(['image' => 'required|' . self::RULE], self::MESSAGES);
        self::save($question, $r->file('image'));
        return back()->with('status', 'Gambar soal disimpan.');
    }
    function destroy(Question $question) {
        $this->mayEdit($question);
        DB::transaction(function () use ($question) { DB::table('question_images')->where('question_id', $question->id)->delete(); $question->update(['image_mime' => null]); });
        return back()->with('status', 'Gambar soal dihapus.');
    }
}
