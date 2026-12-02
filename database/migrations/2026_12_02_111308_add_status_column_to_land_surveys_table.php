<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('land_surveys', function (Blueprint $table) {
            $table->string('status', 20)->default('pending')->after('updated_at')->index();
        });

        // Populate status for existing records
        // We'll use PHP logic since PostgreSQL subquery is complex
        $surveys = DB::table('land_surveys')->get();
        
        foreach ($surveys as $survey) {
            $attachmentCount = DB::table('survey_attachments')
                ->join('survey_lots', 'survey_attachments.survey_lot_id', '=', 'survey_lots.id')
                ->where('survey_lots.land_survey_id', $survey->id)
                ->count();
            
            $status = 'pending';
            if ($attachmentCount >= 2) {
                $status = 'validated';
            } elseif ($attachmentCount >= 1 || (strtotime($survey->updated_at) > strtotime('-7 days'))) {
                $status = 'for_review';
            }
            
            DB::table('land_surveys')
                ->where('id', $survey->id)
                ->update(['status' => $status]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('land_surveys', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
