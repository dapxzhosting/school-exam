<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::create('majors', function (Blueprint $t) {
            $t->id(); $t->string('code', 10)->unique(); $t->string('name'); $t->timestamps();
        });
        Schema::table('classes', function (Blueprint $t) {
            $t->unsignedBigInteger('major_id')->nullable();
            $t->unsignedTinyInteger('grade')->nullable(); // 10, 11, 12
        });
        Schema::table('users', function (Blueprint $t) {
            $t->string('nis')->nullable()->unique();
        });
    }
    public function down(): void {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('nis'));
        Schema::table('classes', fn (Blueprint $t) => $t->dropColumn(['major_id', 'grade']));
        Schema::dropIfExists('majors');
    }
};
