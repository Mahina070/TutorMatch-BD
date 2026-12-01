<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subject_tuition_requirement', function (Blueprint $table) {
            $table->foreignId('tuition_requirement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->restrictOnDelete();
            $table->primary(['tuition_requirement_id', 'subject_id']);
            $table->index('subject_id');
        });

        DB::table('tuition_requirements')
            ->select(['id', 'subject_id'])
            ->orderBy('id')
            ->chunk(500, function ($requirements) {
                DB::table('subject_tuition_requirement')->insert(
                    $requirements->map(fn ($requirement) => [
                        'tuition_requirement_id' => $requirement->id,
                        'subject_id' => $requirement->subject_id,
                    ])->all()
                );
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('subject_tuition_requirement');
    }
};
