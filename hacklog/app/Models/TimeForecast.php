<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimeForecast extends Model
{
    protected $fillable = [
        'user_id',
        'week_start',
        'forecast_hours',
    ];

    protected $casts = [
        'week_start' => 'date',
        'forecast_hours' => 'decimal:1',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
