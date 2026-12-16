<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username')->nullable()->unique()->after('name');
            $table->enum('role', ['student', 'teacher'])->default('student')->after('password');
            $table->string('class_name')->nullable()->after('role');
            $table->string('group_name')->nullable()->after('class_name');
            $table->boolean('is_active')->default(true)->after('group_name');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn([
                'username',
                'role',
                'class_name',
                'group_name',
                'is_active',
            ]);
        });
    }
};
