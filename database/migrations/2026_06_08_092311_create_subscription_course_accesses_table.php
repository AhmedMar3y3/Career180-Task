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
        Schema::create('subscription_course_accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->index()->constrained()->restrictOnDelete();
            $table->foreignId('course_id')->index()->constrained('courses')->restrictOnDelete();
            $table->foreignId('instructor_id')->index()->constrained('instructors')->restrictOnDelete();
            $table->unsignedSmallInteger('allocation_weight')->default(1);
            $table->timestamps();

            $table->unique(['subscription_id', 'course_id']);
            $table->index(['course_id', 'instructor_id']);
            $table->index(['subscription_id', 'instructor_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscription_course_accesses');
    }
};
