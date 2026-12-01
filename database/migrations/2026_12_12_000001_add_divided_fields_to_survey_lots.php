<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        Schema::table('survey_lots', function (Blueprint $table) {
            // True once this lot has been split — the polygon becomes read-only boundary
            $table->boolean('is_divided')->default(false)->after('notes');
            // For child lots created by division: points back to the original parent lot
            $table->unsignedBigInteger('parent_lot_id')->nullable()->after('is_divided');
            $table->foreign('parent_lot_id')->references('id')->on('survey_lots')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('survey_lots', function (Blueprint $table) {
            $table->dropForeign(['parent_lot_id']);
            $table->dropColumn(['is_divided', 'parent_lot_id']);
        });
    }
};
