<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->decimal('converted_amount', 12, 2)->nullable();
            $table->string('trip_currency', 3)->nullable();
            $table->decimal('exchange_rate', 10, 4)->nullable();
            $table->date('exchange_rate_date')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropColumn(['converted_amount', 'trip_currency', 'exchange_rate', 'exchange_rate_date']);
        });
    }
};
