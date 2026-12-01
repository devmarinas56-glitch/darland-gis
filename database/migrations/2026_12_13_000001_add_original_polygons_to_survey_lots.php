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
            // Snapshot of the polygon before any subdivision — never overwritten
            $table->text('original_polygons')->nullable()->after('polygons');
            // ID of the root/ancestor lot (stays constant through all subdivisions)
            $table->unsignedBigInteger('root_lot_id')->nullable()->after('parent_lot_id');
            $table->foreign('root_lot_id')->references('id')->on('survey_lots')->nullOnDelete();
            // When this lot was divided
            $table->timestamp('divided_at')->nullable()->after('root_lot_id');
            // Who performed the division
            $table->unsignedBigInteger('divided_by')->nullable()->after('divided_at');
            $table->foreign('divided_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('survey_lots', function (Blueprint $table) {
            $table->dropForeign(['root_lot_id']);
            $table->dropForeign(['divided_by']);
            $table->dropColumn(['original_polygons', 'root_lot_id', 'divided_at', 'divided_by']);
        });
    }
};
