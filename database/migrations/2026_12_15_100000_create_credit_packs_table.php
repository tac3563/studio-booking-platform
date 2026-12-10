<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('credit_packs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('studio_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->unsignedSmallInteger('credits');
            $table->unsignedInteger('price_pence');
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['studio_id', 'name']);
            // Target for payments' composite foreign key, which keeps a payment's pack in its studio.
            $table->unique(['studio_id', 'id']);
        });

        DB::statement('ALTER TABLE credit_packs ADD CONSTRAINT credit_packs_credits_range CHECK (credits BETWEEN 1 AND 100)');
        // Stripe's smallest GBP charge is 30p.
        DB::statement('ALTER TABLE credit_packs ADD CONSTRAINT credit_packs_price_minimum CHECK (price_pence >= 30)');
    }

    public function down(): void
    {
        Schema::dropIfExists('credit_packs');
    }
};
