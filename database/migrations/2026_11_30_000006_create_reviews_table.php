<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained('applications')->cascadeOnDelete();
            $table->foreignId('tutor_profile_id')->constrained('tutor_profiles')->cascadeOnDelete();
            $table->foreignId('reviewer_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');            // 1-5, validated in the controller
            $table->text('comment')->nullable();
            $table->enum('status', ['pending', 'published', 'hidden'])->default('pending');
            $table->timestamps();

            $table->unique('application_id');                 // one review per engagement
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
