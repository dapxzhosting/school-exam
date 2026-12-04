<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('student');
            $t->unsignedBigInteger('class_id')->nullable();
        });
        Schema::create('classes', function (Blueprint $t) { $t->id(); $t->string('name'); $t->timestamps(); });
        Schema::create('subjects', function (Blueprint $t) { $t->id(); $t->string('name'); $t->timestamps(); });
        Schema::create('questions', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id'); $t->foreignId('subject_id');
            $t->string('type')->default('mcq'); $t->text('body'); $t->unsignedInteger('points')->default(1); $t->timestamps();
        });
        Schema::create('question_options', function (Blueprint $t) {
            $t->id(); $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->text('label'); $t->boolean('is_correct')->default(false);
        });
        Schema::create('exams', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id'); $t->foreignId('subject_id'); $t->unsignedBigInteger('class_id')->nullable();
            $t->string('title'); $t->unsignedInteger('duration'); $t->dateTime('start_at'); $t->dateTime('end_at');
            $t->string('token')->nullable(); $t->boolean('shuffle')->default(true); $t->timestamps();
        });
        Schema::create('exam_question', function (Blueprint $t) {
            $t->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $t->foreignId('question_id')->constrained()->cascadeOnDelete();
            $t->primary(['exam_id', 'question_id']);
        });
        Schema::create('exam_sessions', function (Blueprint $t) {
            $t->id(); $t->foreignId('exam_id')->constrained()->cascadeOnDelete(); $t->foreignId('user_id');
            $t->dateTime('started_at'); $t->dateTime('finished_at')->nullable(); $t->decimal('score', 8, 2)->nullable();
            $t->timestamps(); $t->unique(['exam_id', 'user_id']);
        });
        Schema::create('answers', function (Blueprint $t) {
            $t->id(); $t->foreignId('exam_session_id')->constrained()->cascadeOnDelete(); $t->foreignId('question_id');
            $t->unsignedBigInteger('option_id')->nullable(); $t->text('text')->nullable(); $t->decimal('score', 8, 2)->nullable();
            $t->timestamps(); $t->unique(['exam_session_id', 'question_id']);
        });
    }
    public function down(): void {
        foreach (['answers','exam_sessions','exam_question','exams','question_options','questions','subjects','classes'] as $x) Schema::dropIfExists($x);
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'class_id']));
    }
};
