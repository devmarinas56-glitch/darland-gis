<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SurveyLot extends Model
{
    protected $fillable = [
        'land_survey_id', 'lot_number', 'owner_name',
        'area', 'land_type', 'polygons', 'notes',
        'is_divided', 'parent_lot_id',
        'original_polygons', 'root_lot_id', 'divided_at', 'divided_by',
    ];

    public function survey()
    {
        return $this->belongsTo(LandSurvey::class, 'land_survey_id');
    }

    public function children()
    {
        return $this->hasMany(SurveyLot::class, 'parent_lot_id');
    }

    public function parent()
    {
        return $this->belongsTo(SurveyLot::class, 'parent_lot_id');
    }

    public function attachments()
    {
        return $this->hasMany(SurveyAttachment::class, 'survey_lot_id')
                    ->select(SurveyAttachment::META)
                    ->orderBy('created_at');
    }

    public function getParsedPolygonsAttribute(): array
    {
        return json_decode($this->polygons ?? '[]', true) ?: [];
    }
}
