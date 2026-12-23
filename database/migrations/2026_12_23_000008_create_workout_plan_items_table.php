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
        Schema::create('workout_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workout_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exercise_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedSmallInteger('sets')->default(3);
            $table->unsignedSmallInteger('reps')->default(10);
            $table->unsignedSmallInteger('rest_seconds')->default(45);
            $table->string('unit', 20)->default('repetisi');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['workout_plan_id', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workout_plan_items');
    }
};
