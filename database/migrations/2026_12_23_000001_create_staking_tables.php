<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Owner's private staking record (App\Services\Staking). Separate from
// accumulator_bundles on purpose: those are the paid VIP slips and their public record.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('predictions', function (Blueprint $table) {
            $table->float('odds_latest')->nullable(); // last price seen before kickoff; `odds` stays the price at pick time
        });

        Schema::create('stake_settings', function (Blueprint $table) {
            $table->id();
            $table->boolean('enabled')->default(true); // false = "Stop everything"
            $table->unsignedInteger('starting_bank')->default(50000); // naira, as are the rest
            $table->unsignedInteger('banker_stake')->default(5000);
            $table->unsignedInteger('odds5_stake')->default(1000);
            $table->unsignedInteger('daily_limit')->default(7000);
            $table->unsignedInteger('pause_level')->default(25000);
            $table->date('morning_sent_for')->nullable();
            $table->timestamps();
        });

        Schema::create('stake_slips', function (Blueprint $table) {
            $table->id();
            $table->date('date'); // Lagos day
            $table->string('type', 20); // banker_2 | odds_5
            $table->unsignedTinyInteger('slip_number')->default(1);
            $table->decimal('combined_odds', 10, 2);
            $table->unsignedInteger('stake');
            $table->string('status', 10)->default('pending'); // pending | won | lost | void | review
            $table->decimal('payout', 12, 2)->nullable(); // test record
            $table->timestamp('locked_at')->nullable();
            $table->timestamp('settled_at')->nullable();
            // Real record: filled only when the owner marks the slip as placed.
            $table->timestamp('placed_at')->nullable();
            $table->decimal('actual_odds', 10, 2)->nullable();
            $table->unsignedInteger('actual_stake')->nullable();
            $table->decimal('actual_payout', 12, 2)->nullable();
            $table->timestamp('messaged_at')->nullable();
            $table->timestamp('summarised_at')->nullable();
            $table->timestamps();

            $table->unique(['date', 'type', 'slip_number']);
        });

        Schema::create('stake_slip_legs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stake_slip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('prediction_id')->constrained()->restrictOnDelete(); // a pick on a slip is money history
            $table->decimal('odds', 8, 2);
            $table->unsignedInteger('position')->default(0);

            $table->unique(['stake_slip_id', 'prediction_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stake_slip_legs');
        Schema::dropIfExists('stake_slips');
        Schema::dropIfExists('stake_settings');
        Schema::table('predictions', fn (Blueprint $table) => $table->dropColumn('odds_latest'));
    }
};
