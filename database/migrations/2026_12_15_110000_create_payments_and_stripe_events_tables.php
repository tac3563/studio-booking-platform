<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('studio_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('credit_pack_id');
            $table->string('stripe_checkout_session_id')->nullable()->unique();
            $table->enum('status', ['pending', 'paid', 'expired'])->default('pending');
            // What was bought, copied from the pack, so later price changes don't rewrite history.
            $table->unsignedSmallInteger('credits');
            $table->unsignedInteger('amount_pence');
            $table->char('currency', 3);
            $table->timestampTz('paid_at')->nullable();
            $table->timestamps();

            $table->unique(['studio_id', 'id']);
            $table->index(['studio_id', 'user_id']);
        });

        DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_member_foreign FOREIGN KEY (studio_id, user_id) REFERENCES studio_user (studio_id, user_id) ON DELETE CASCADE');
        DB::statement('ALTER TABLE payments ADD CONSTRAINT payments_credit_pack_foreign FOREIGN KEY (studio_id, credit_pack_id) REFERENCES credit_packs (studio_id, id)');
        DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_paid_at_matches_status CHECK ((status = 'paid') = (paid_at IS NOT NULL))");

        // Every Stripe event handled, so a repeated delivery is recognised and ignored.
        Schema::create('stripe_events', function (Blueprint $table) {
            $table->id();
            $table->string('stripe_event_id')->unique();
            $table->string('type');
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::table('credit_ledger_entries', function (Blueprint $table) {
            $table->unsignedBigInteger('payment_id')->nullable()->after('booking_id');
            $table->index('payment_id');
        });

        DB::statement('ALTER TABLE credit_ledger_entries ADD CONSTRAINT credit_ledger_entries_payment_foreign FOREIGN KEY (studio_id, payment_id) REFERENCES payments (studio_id, id) ON DELETE CASCADE');
        // Bought credits always come from a payment, and a payment adds its credits once.
        DB::statement("ALTER TABLE credit_ledger_entries ADD CONSTRAINT credit_ledger_entries_purchase_has_payment CHECK (reason <> 'purchased' OR payment_id IS NOT NULL)");
        DB::statement("CREATE UNIQUE INDEX credit_ledger_entries_once_per_payment ON credit_ledger_entries (payment_id) WHERE reason = 'purchased'");
    }

    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS credit_ledger_entries_once_per_payment');
        DB::statement('ALTER TABLE credit_ledger_entries DROP CONSTRAINT IF EXISTS credit_ledger_entries_purchase_has_payment');
        DB::statement('ALTER TABLE credit_ledger_entries DROP CONSTRAINT IF EXISTS credit_ledger_entries_payment_foreign');

        Schema::table('credit_ledger_entries', function (Blueprint $table) {
            $table->dropColumn('payment_id');
        });

        Schema::dropIfExists('stripe_events');
        Schema::dropIfExists('payments');
    }
};
