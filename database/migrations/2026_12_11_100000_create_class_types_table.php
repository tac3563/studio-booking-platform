<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('class_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('studio_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('description', 500)->nullable();
            $table->unsignedSmallInteger('duration_minutes');
            $table->unsignedSmallInteger('capacity');
            $table->timestamps();

            $table->unique(['studio_id', 'name']);
        });

        // Unsigned columns still allow 0 in Postgres, so these keep classes at least a minute long and a place big.
        DB::statement('ALTER TABLE class_types ADD CONSTRAINT class_types_duration_positive CHECK (duration_minutes > 0)');
        DB::statement('ALTER TABLE class_types ADD CONSTRAINT class_types_capacity_positive CHECK (capacity > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('class_types');
    }
};
