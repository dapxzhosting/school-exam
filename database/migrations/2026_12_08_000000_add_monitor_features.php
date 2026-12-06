<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        // Terakhir kali halaman ujian siswa "terlihat" (detak berkala) -> indikator online/offline di pemantauan guru.
        Schema::table('exam_sessions', fn (Blueprint $t) => $t->timestamp('last_seen_at')->nullable());
        // Pengumuman dari guru untuk peserta yang sedang mengerjakan ujian.
        Schema::create('exam_announcements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('body', 300);
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('exam_announcements');
        Schema::table('exam_sessions', fn (Blueprint $t) => $t->dropColumn('last_seen_at'));
    }
};
