<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LandSurvey extends Model
{
    protected $fillable = [
        'lsn', 'original_owner', 'municipality', 'date_registered',
        'total_area', 'center_lat', 'center_lng', 'lot_count',
        'notes', 'created_by', 'status',
    ];

    public function lots()
    {
        return $this->hasMany(SurveyLot::class)->orderBy('lot_number');
    }

    public function attachments()
    {
        // Listing never loads the stored files themselves (see SurveyAttachment::META)
        return $this->hasMany(SurveyAttachment::class, 'land_survey_id')
                    ->select(SurveyAttachment::META)
                    ->whereNull('survey_lot_id')
                    ->orderBy('created_at');
    }

    // Area per lot (equal division)
    public function getAreaPerLotAttribute(): float
    {
        return $this->lot_count > 0 ? round($this->total_area / $this->lot_count, 2) : 0;
    }

    /**
     * Recalculate and update the status based on attachments.
     * Called whenever attachments are added/removed.
     */
    public function updateStatus(): void
    {
        $attachmentCount = $this->lots()
            ->join('survey_attachments', 'survey_lots.id', '=', 'survey_attachments.survey_lot_id')
            ->count();

        $status = 'pending';
        if ($attachmentCount >= 2) {
            $status = 'validated';
        } elseif ($attachmentCount >= 1 || $this->updated_at->gt(now()->subDays(7))) {
            $status = 'for_review';
        }

        $this->update(['status' => $status]);
    }
}
