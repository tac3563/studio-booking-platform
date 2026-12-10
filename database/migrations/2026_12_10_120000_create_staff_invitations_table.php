<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('studio_id')->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->foreignId('invited_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestampTz('expires_at');
            $table->timestampTz('accepted_at')->nullable();
            $table->foreignId('accepted_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // One pending invitation per studio and email. Accepted ones don't count, so
        // someone who left can be invited again. Laravel has no fluent partial index.
        DB::statement('CREATE UNIQUE INDEX staff_invitations_pending_unique ON staff_invitations (studio_id, email) WHERE accepted_at IS NULL');
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_invitations');
    }
};
