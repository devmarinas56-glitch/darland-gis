<?php
use Illuminate\Support\Facades\DB;
Route::get('/dbcheck-lots', function() {
    $lots = DB::table('survey_lots')
        ->select('id','land_survey_id','lot_number','owner_name','area','is_divided','parent_lot_id')
        ->orderBy('land_survey_id')->orderBy('lot_number')
        ->limit(40)->get();
    return response()->json($lots);
});
