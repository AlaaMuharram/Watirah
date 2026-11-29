<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_indicators', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('name', 200);
            $table->text('measurement_method');
            $table->string('target', 100);
            $table->string('measurement_tool', 200)->nullable();
            $table->decimal('current_result', 8, 2)->nullable();
            $table->string('evaluation_status', 30)->default('pending');
            $table->timestamps();
            $table->index(['store_id', 'evaluation_status']);
        });

        Schema::create('test_cases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('test_category', 100);
            $table->text('input_data');
            $table->text('expected_result');
            $table->text('actual_result')->nullable();
            $table->string('status', 20)->default('pending');
            $table->text('error_description')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();
            $table->index(['store_id', 'test_category', 'status']);
        });

        Schema::create('test_executions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->foreignId('test_case_id')->constrained()->cascadeOnDelete();
            $table->text('actual_result');
            $table->string('status', 20);
            $table->text('error_description')->nullable();
            $table->timestamp('executed_at');
            $table->timestamps();
        });

        Schema::create('ai_evaluation_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('criterion', 200);
            $table->integer('successful_cases');
            $table->integer('total_cases');
            $table->boolean('is_baseline')->default(false);
            $table->timestamp('evaluated_at');
            $table->timestamps();
            $table->index(['store_id', 'is_baseline']);
        });

        Schema::create('user_test_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('user_category', 100);
            $table->boolean('task_completed');
            $table->integer('completion_time_seconds')->nullable();
            $table->unsignedTinyInteger('ease_score');
            $table->text('feedback')->nullable();
            $table->text('difficulties')->nullable();
            $table->timestamps();
        });

        Schema::create('feedback_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->text('description');
            $table->string('category', 100);
            $table->string('impact_level', 20);
            $table->string('implementation_effort', 20);
            $table->unsignedTinyInteger('priority')->default(1);
            $table->string('assigned_team_member', 200)->nullable();
            $table->string('status', 30)->default('open');
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('improvement_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->cascadeOnDelete();
            $table->string('description', 200);
            $table->string('data_source', 200);
            $table->decimal('previous_result', 8, 2);
            $table->decimal('current_result', 8, 2)->nullable();
            $table->decimal('improvement_percentage', 8, 2)->nullable();
            $table->string('priority', 20)->default('medium');
            $table->string('status', 30)->default('planned');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('improvement_history');
        Schema::dropIfExists('feedback_records');
        Schema::dropIfExists('user_test_sessions');
        Schema::dropIfExists('ai_evaluation_results');
        Schema::dropIfExists('test_executions');
        Schema::dropIfExists('test_cases');
        Schema::dropIfExists('performance_indicators');
    }
};
