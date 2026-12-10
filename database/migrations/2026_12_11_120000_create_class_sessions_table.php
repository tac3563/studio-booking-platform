<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE class_schedules ADD CONSTRAINT class_schedules_studio_id_id_unique UNIQUE (studio_id, id)');

        Schema::create('class_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('studio_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('class_schedule_id')->nullable();
            $table->unsignedBigInteger('class_type_id');
            $table->unsignedBigInteger('instructor_id')->nullable();
            $table->timestampTz('starts_at');
            $table->timestampTz('ends_at');
            $table->unsignedSmallInteger('capacity');
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestamps();

            $table->foreign(['studio_id', 'class_schedule_id'])->references(['studio_id', 'id'])->on('class_schedules');
            $table->foreign(['studio_id', 'class_type_id'])->references(['studio_id', 'id'])->on('class_types');
            // Generation can run again safely: a schedule has at most one session at each start.
            $table->unique(['class_schedule_id', 'starts_at']);
            $table->index(['studio_id', 'starts_at']);
        });

        DB::statement('ALTER TABLE class_sessions ADD CONSTRAINT class_sessions_instructor_foreign FOREIGN KEY (studio_id, instructor_id) REFERENCES studio_user (studio_id, user_id) ON DELETE SET NULL (instructor_id)');
        DB::statement('ALTER TABLE class_sessions ADD CONSTRAINT class_sessions_capacity_positive CHECK (capacity > 0)');
        DB::statement('ALTER TABLE class_sessions ADD CONSTRAINT class_sessions_ends_after_start CHECK (ends_at > starts_at)');
    }

    public function down(): void
    {
        Schema::dropIfExists('class_sessions');
        DB::statement('ALTER TABLE class_schedules DROP CONSTRAINT class_schedules_studio_id_id_unique');
    }
};
