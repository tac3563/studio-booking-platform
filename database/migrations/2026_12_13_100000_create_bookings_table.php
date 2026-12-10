<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE class_sessions ADD CONSTRAINT class_sessions_studio_id_id_unique UNIQUE (studio_id, id)');

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('studio_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('class_session_id');
            $table->unsignedBigInteger('user_id');
            $table->enum('status', ['booked', 'cancelled', 'attended', 'no_show'])->default('booked');
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestamps();

            $table->unique(['studio_id', 'id']);
            $table->index(['class_session_id', 'status']);
            $table->index(['studio_id', 'user_id']);
        });

        // A booking's session and member are in its own studio. Leaving the studio removes their bookings, like their credits.
        DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_session_foreign FOREIGN KEY (studio_id, class_session_id) REFERENCES class_sessions (studio_id, id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE bookings ADD CONSTRAINT bookings_member_foreign FOREIGN KEY (studio_id, user_id) REFERENCES studio_user (studio_id, user_id) ON DELETE CASCADE');
        // One place per person per class. Cancelled bookings don't count, so they can book again.
        DB::statement("CREATE UNIQUE INDEX bookings_one_active_per_member ON bookings (class_session_id, user_id) WHERE status <> 'cancelled'");
        DB::statement("ALTER TABLE bookings ADD CONSTRAINT bookings_cancelled_at_matches_status CHECK ((status = 'cancelled') = (cancelled_at IS NOT NULL))");

        Schema::table('credit_ledger_entries', function (Blueprint $table) {
            $table->unsignedBigInteger('booking_id')->nullable()->after('reason');
            $table->index('booking_id');
        });

        DB::statement('ALTER TABLE credit_ledger_entries ADD CONSTRAINT credit_ledger_entries_booking_foreign FOREIGN KEY (studio_id, booking_id) REFERENCES bookings (studio_id, id) ON DELETE CASCADE');
        // Spending a credit is always for a booking, and a booking spends one credit and is refunded at most once.
        DB::statement("ALTER TABLE credit_ledger_entries ADD CONSTRAINT credit_ledger_entries_spent_has_booking CHECK (reason <> 'spent' OR booking_id IS NOT NULL)");
        DB::statement('CREATE UNIQUE INDEX credit_ledger_entries_once_per_booking ON credit_ledger_entries (booking_id, reason) WHERE booking_id IS NOT NULL');
    }

    public function down(): void
    {
        Schema::table('credit_ledger_entries', function (Blueprint $table) {
            $table->dropForeign('credit_ledger_entries_booking_foreign');
            $table->dropIndex('credit_ledger_entries_once_per_booking');
            $table->dropColumn('booking_id');
        });
        DB::statement('ALTER TABLE credit_ledger_entries DROP CONSTRAINT IF EXISTS credit_ledger_entries_spent_has_booking');
        Schema::dropIfExists('bookings');
        DB::statement('ALTER TABLE class_sessions DROP CONSTRAINT class_sessions_studio_id_id_unique');
    }
};
