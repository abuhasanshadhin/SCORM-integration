<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('scorm_tracks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreignId('scorm_package_id')->constrained()->cascadeOnDelete();
            $table->string('cmi_core_lesson_status')->default('not attempted');
            $table->float('cmi_core_score_raw')->nullable();
            $table->string('cmi_core_lesson_location')->nullable();
            $table->timestamps();

            $table->foreign('scorm_package_id')
                ->references('id')
                ->on('scorm_packages')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scorm_tracks');
    }
};
