<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('role', ['student', 'tutor', 'admin'])->default('student')->after('email');
            $table->string('phone', 20)->nullable()->after('role');
            $table->enum('status', ['active', 'suspended'])->default('active')->after('phone');
            // Student sign-up extras (area + preferred study times)
            $table->foreignId('area_id')->nullable()->after('status')->constrained('areas')->nullOnDelete();
            $table->json('preferred_times')->nullable()->after('area_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('area_id');
            $table->dropColumn(['role', 'phone', 'status', 'preferred_times']);
        });
    }
};
