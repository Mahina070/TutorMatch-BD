<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_verifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('academic_document_type')->nullable();
            $table->string('academic_document_path')->nullable();
            $table->string('identity_document_type')->nullable();
            $table->string('identity_document_path')->nullable();
            $table->string('nid_document_path')->nullable();
            $table->string('birth_certificate_document_path')->nullable();
            $table->enum('status', ['pending', 'approved'])->default('pending');
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_verifications');
    }
};
