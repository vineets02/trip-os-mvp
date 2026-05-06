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
        // Checklist Items: make category_id nullable, add share_settings
        Schema::table('checklist_items', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->change();
            if (!Schema::hasColumn('checklist_items', 'share_settings')) {
                $table->string('share_settings')->default('shared')->after('name');
            }
        });

        // Notes: add share_settings
        Schema::table('notes', function (Blueprint $table) {
            if (!Schema::hasColumn('notes', 'share_settings')) {
                $table->string('share_settings')->default('shared')->after('content');
            }
        });

        // Expenses: make category_id nullable, rename title to description
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->change();
            if (Schema::hasColumn('expenses', 'title')) {
                $table->renameColumn('title', 'description');
            }
            if (!Schema::hasColumn('expenses', 'payment_method')) {
                $table->string('payment_method')->nullable()->after('date');
            }
        });
        
        // Documents: ensure type and share_settings exist
        Schema::table('documents', function (Blueprint $table) {
           if (!Schema::hasColumn('documents', 'share_settings')) {
                $table->string('share_settings')->default('shared')->after('mime_type');
           }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Not implemented for this fix
    }
};
