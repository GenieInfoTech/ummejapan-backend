<?php

namespace Botble\CarManager\Models;

use Botble\Base\Enums\BaseStatusEnum;
use Botble\Base\Models\BaseModel;
use Botble\CarManager\Models\Concerns\HasActiveCarsRelation;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CarAmenity extends BaseModel
{
    use HasActiveCarsRelation;

    protected $table = 'cr_car_amenities';

    protected $fillable = [
        'name',
        'icon',
        'category_id',
        'status',
        'order',
    ];

    protected $casts = [
        'status' => BaseStatusEnum::class,
    ];

    public function cars(): BelongsToMany
    {
        return $this->belongsToMany(Car::class, 'cr_cars_amenities', 'cr_car_amenity_id', 'cr_car_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CarAmenityCategory::class, 'category_id');
    }
}
