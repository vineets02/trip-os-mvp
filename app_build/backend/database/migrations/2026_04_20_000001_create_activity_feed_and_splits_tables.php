<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Activity Feed — shared log of what everyone is doing in the trip
        Schema::create('trip_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trip_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            // actor_name cached so feed still shows if user is removed
            $table->string('actor_name');
            // e.g. "expense.created", "itinerary.updated", "member.joined"
            $table->string('event_type', 60)->index();
            $table->string('description');           // Human-readable event summary
            $table->json('meta')->nullable();         // Optional context (id, amount, etc.)
            $table->timestamps();

            $table->index(['trip_id', 'created_at']);
        });

        // 2. Expense split — tracks per-member share of a group expense
        Schema::create('expense_splits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('expense_id')->constrained()->onDelete('cascade');
            $table->foreignId('user_id')->constrained()->onDelete('cascade');    // who owes
            $table->foreignId('paid_by_user_id')->constrained('users')->onDelete('cascade'); // who paid
            $table->decimal('share_amount', 12, 2);
            $table->boolean('is_settled')->default(false);
            $table->timestamp('settled_at')->nullable();
            $table->timestamps();

            $table->unique(['expense_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expense_splits');
        Schema::dropIfExists('trip_activity_logs');
    }
};
