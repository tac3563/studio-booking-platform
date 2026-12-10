<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Targets for the composite foreign keys below, which keep a schedule's class type and instructor in its own studio.
        DB::statement('ALTER TABLE class_types ADD CONSTRAINT class_types_studio_id_id_unique UNIQUE (studio_id, id)');

        Schema::create('class_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('studio_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('class_type_id');
            $table->unsignedBigInteger('instructor_id')->nullable();
            $table->unsignedTinyInteger('weekday');
            $table->time('starts_at');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->timestamps();

            $table->foreign(['studio_id', 'class_type_id'])->references(['studio_id', 'id'])->on('class_types');
            $table->index(['studio_id', 'weekday']);
        });

        // Removing someone from the studio leaves their schedules without an instructor rather than blocking it.
        DB::statement('ALTER TABLE class_schedules ADD CONSTRAINT class_schedules_instructor_foreign FOREIGN KEY (studio_id, instructor_id) REFERENCES studio_user (studio_id, user_id) ON DELETE SET NULL (instructor_id)');
        DB::statement('ALTER TABLE class_schedules ADD CONSTRAINT class_schedules_weekday_iso CHECK (weekday BETWEEN 1 AND 7)');
        DB::statement('ALTER TABLE class_schedules ADD CONSTRAINT class_schedules_ends_after_start CHECK (ends_on IS NULL OR ends_on >= starts_on)');
    }

    public function down(): void
    {
        Schema::dropIfExists('class_schedules');
        DB::statement('ALTER TABLE class_types DROP CONSTRAINT class_types_studio_id_id_unique');
    }
};
