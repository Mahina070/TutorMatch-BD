<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tuition_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();   // the student/parent
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->foreignId('grade_level_id')->constrained()->restrictOnDelete();
            $table->foreignId('area_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('budget_min')->default(0);
            $table->unsignedInteger('budget_max');
            $table->json('preferred_times')->nullable();
            $table->string('teaching_mode', 30)->default('Home tuition');
            $table->unsignedTinyInteger('min_experience_years')->default(0);  // 0 = no preference
            $table->text('notes')->nullable();
            $table->enum('status', ['active', 'closed', 'removed'])->default('active');
            $table->timestamps();

            $table->index(['status', 'subject_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tuition_requirements');
    }
};
