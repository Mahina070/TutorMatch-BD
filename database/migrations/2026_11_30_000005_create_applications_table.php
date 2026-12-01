<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One table for both directions:
        //   initiated_by = tutor   -> the tutor applied to a post
        //   initiated_by = student -> the student sent a request to the tutor
        // The OTHER side accepts or rejects. An accepted row = a confirmed tuition.
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tuition_requirement_id')->constrained('tuition_requirements')->cascadeOnDelete();
            $table->foreignId('tutor_profile_id')->constrained('tutor_profiles')->cascadeOnDelete();
            $table->enum('initiated_by', ['tutor', 'student']);
            $table->text('message')->nullable();
            $table->enum('status', ['pending', 'accepted', 'rejected', 'withdrawn'])->default('pending');
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['tuition_requirement_id', 'tutor_profile_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
