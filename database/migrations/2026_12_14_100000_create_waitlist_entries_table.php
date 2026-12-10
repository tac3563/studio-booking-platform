<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('waitlist_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('studio_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('class_session_id');
            $table->unsignedBigInteger('user_id');
            $table->timestampTz('created_at')->useCurrent();

            $table->unique(['class_session_id', 'user_id']);
            // Promotion reads a class's queue in this order.
            $table->index(['class_session_id', 'created_at', 'id']);
        });

        DB::statement('ALTER TABLE waitlist_entries ADD CONSTRAINT waitlist_entries_session_foreign FOREIGN KEY (studio_id, class_session_id) REFERENCES class_sessions (studio_id, id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE waitlist_entries ADD CONSTRAINT waitlist_entries_member_foreign FOREIGN KEY (studio_id, user_id) REFERENCES studio_user (studio_id, user_id) ON DELETE CASCADE');
    }

    public function down(): void
    {
        Schema::dropIfExists('waitlist_entries');
    }
};
