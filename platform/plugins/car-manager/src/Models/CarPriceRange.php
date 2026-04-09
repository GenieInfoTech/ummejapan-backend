<?php

namespace Botble\CarManager\Models;

use Botble\Base\Models\BaseModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CarPriceRange extends BaseModel
{
    protected $table = 'cr_car_price_ranges';

    protected $fillable = [
        'car_id',
        'min_days',
        'max_days',
        'price_per_day',
    ];

    protected $casts = [
        'min_days' => 'integer',
        'max_days' => 'integer',
        'price_per_day' => 'decimal:2',
    ];

    public function car(): BelongsTo
    {
        return $this->belongsTo(Car::class, 'car_id');
    }
}
