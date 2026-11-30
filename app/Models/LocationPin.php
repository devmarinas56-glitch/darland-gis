<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LocationPin extends Model
{
    protected $fillable = [
        'name', 'municipality', 'province', 'pin_type', 'lat', 'lng', 'created_by',
    ];

    protected $casts = [
        'lat' => 'float',
        'lng' => 'float',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
