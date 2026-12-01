<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutor_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('education')->nullable();
            $table->text('bio')->nullable();
            $table->unsignedTinyInteger('experience_years')->default(0);
            $table->unsignedInteger('monthly_fee')->default(0);
            $table->json('teaching_modes')->nullable();     // ["Home tuition","Online"]
            $table->json('available_times')->nullable();    // ["Morning","Evening"]
            $table->enum('verification_status', ['draft', 'submitted', 'approved', 'rejected'])->default('draft');
            $table->text('verification_note')->nullable();  // reason when rejected
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique('user_id');
        });

        $pivots = [
            ['subject_tutor_profile',     'subject_id',     'subjects'],
            ['grade_level_tutor_profile', 'grade_level_id', 'grade_levels'],
            ['area_tutor_profile',        'area_id',        'areas'],
        ];
        foreach ($pivots as [$name, $column, $referenced]) {
            Schema::create($name, function (Blueprint $table) use ($column, $referenced) {
                $table->foreignId('tutor_profile_id')->constrained('tutor_profiles')->cascadeOnDelete();
                $table->foreignId($column)->constrained($referenced)->cascadeOnDelete();
                $table->primary(['tutor_profile_id', $column]);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('area_tutor_profile');
        Schema::dropIfExists('grade_level_tutor_profile');
        Schema::dropIfExists('subject_tutor_profile');
        Schema::dropIfExists('tutor_profiles');
    }
};
