<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('studio_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('user_id');
            $table->integer('amount');
            $table->enum('reason', ['granted', 'purchased', 'spent', 'refunded', 'expired']);
            $table->string('note', 200)->nullable();
            $table->foreignId('created_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['studio_id', 'user_id']);
        });

        // Credits belong to a membership: they can only be given to someone in the studio, and go when they leave it.
        DB::statement('ALTER TABLE credit_ledger_entries ADD CONSTRAINT credit_ledger_entries_member_foreign FOREIGN KEY (studio_id, user_id) REFERENCES studio_user (studio_id, user_id) ON DELETE CASCADE');
        DB::statement("ALTER TABLE credit_ledger_entries ADD CONSTRAINT credit_ledger_entries_amount_sign CHECK ((reason IN ('granted', 'purchased', 'refunded') AND amount > 0) OR (reason IN ('spent', 'expired') AND amount < 0))");
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_ledger_entries');
    }
};
