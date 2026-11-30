<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Barangay extends Model
{
    protected $fillable = [
        'name', 'municipality', 'province', 'lat', 'lng', 'created_by',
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
