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
        Schema::create('experiment_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('experiment_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['not_started', 'in_progress', 'completed'])->default('not_started');
            $table->json('observation_data_json')->nullable();
            $table->json('checkpoint_logs_json')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('experiment_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('experiment_attempts')->cascadeOnDelete();
            $table->text('hypothesis')->nullable();
            $table->string('var_manipulated')->nullable();
            $table->string('var_responding')->nullable();
            $table->string('var_fixed')->nullable();
            $table->text('conclusion')->nullable();
            $table->json('answers_json')->nullable();
            $table->unsignedTinyInteger('suggested_tp')->nullable();
            $table->unsignedTinyInteger('confirmed_tp')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('experiment_reports');
        Schema::dropIfExists('experiment_attempts');
    }
};
