<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        // Penanda halaman ujian yang sedang aktif: dipakai untuk mendeteksi refresh / tab ganda.
        Schema::table('exam_sessions', fn (Blueprint $t) => $t->string('page_token', 40)->nullable());
        // Gambar soal disimpan di database (base64) karena filesystem Railway tidak persisten antar-deploy.
        Schema::table('questions', fn (Blueprint $t) => $t->string('image_mime', 30)->nullable());
        Schema::create('question_images', function (Blueprint $t) {
            $t->id();
            $t->foreignId('question_id')->unique()->constrained()->cascadeOnDelete();
            $t->longText('data');
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('question_images');
        Schema::table('questions', fn (Blueprint $t) => $t->dropColumn('image_mime'));
        Schema::table('exam_sessions', fn (Blueprint $t) => $t->dropColumn('page_token'));
    }
};
