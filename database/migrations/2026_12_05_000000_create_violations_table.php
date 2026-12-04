<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('violations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('exam_session_id')->constrained()->cascadeOnDelete();
            $t->string('type', 30);
            $t->timestamp('created_at')->useCurrent();
        });
    }
    public function down(): void { Schema::dropIfExists('violations'); }
};
