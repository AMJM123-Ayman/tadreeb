<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('title_en', 200)->nullable();
            $table->string('type', 20);
            $table->foreignId('trainer_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->decimal('fee', 12, 2);
            $table->unsignedSmallInteger('max_seats');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 20)->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('course_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('weekday');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->timestamps();
        });

        Schema::create('course_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->restrictOnDelete();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('trainer_id')->constrained()->restrictOnDelete();
            $table->date('date');
            $table->time('starts_at');
            $table->time('ends_at');
            $table->string('status', 20)->default('scheduled');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['room_id', 'date']);
            $table->index(['trainer_id', 'date']);
            $table->index(['course_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('course_sessions');
        Schema::dropIfExists('course_slots');
        Schema::dropIfExists('courses');
    }
};
