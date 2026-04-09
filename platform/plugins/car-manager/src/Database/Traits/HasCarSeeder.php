<?php

namespace Botble\CarManager\Database\Traits;

use Botble\ACL\Models\User;
use Botble\Base\Facades\MetaBox;
use Botble\CarManager\Enums\CarConditionEnum;
use Botble\CarManager\Enums\CarForSaleStatusEnum;
use Botble\CarManager\Enums\CarStatusEnum;
use Botble\CarManager\Enums\ModerationStatusEnum;
use Botble\CarManager\Models\Car;
use Botble\CarManager\Models\CarAmenity;
use Botble\CarManager\Models\CarColor;
use Botble\CarManager\Models\CarFuel;
use Botble\CarManager\Models\CarTransmission;
use Botble\CarManager\Models\CarMake;
use Botble\CarManager\Models\CarType;
use Botble\CarManager\Models\Customer;
use Botble\Faq\Models\Faq;
use Botble\Location\Models\City;
use Botble\Location\Models\Country;
use Botble\Location\Models\State;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

trait HasCarSeeder
{
    protected function createCars(array $cars, bool $truncate = true): void
    {
        if ($truncate) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0;');
            Car::query()->truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1;');
        }

        $makeIds = CarMake::query()->pluck('id')->all();
        $vehicleTypeIds = CarType::query()->pluck('id')->all();
        $fuelTypeIds = CarFuel::query()->pluck('id')->all();
        $transmissionTypeIds = CarTransmission::query()->pluck('id')->all();
        $colorIds = CarColor::query()->pluck('id')->all();
        $vendorIds = Customer::query()->where('is_vendor', 1)->pluck('id')->all();
        $amenityIds = CarAmenity::query()->pluck('id')->all();
        $faqIds = is_plugin_active('faq') ? Faq::query()->pluck('id') : collect();

        // Get cities and states if location plugin is active
        $cityIds = [];
        $stateData = [];
        if (is_plugin_active('location')) {
            $cities = City::query()->with(['state', 'country'])->wherePublished()->get();
            if ($cities->isNotEmpty()) {
                foreach ($cities as $city) {
                    $cityIds[] = [
                        'city_id' => $city->id,
                        'state_id' => $city->state_id,
                        'country_id' => $city->country_id,
                    ];
                }
            } else {
                // If no cities, just get states with their countries
                $states = State::query()->with('country')->wherePublished()->get();
                if ($states->isNotEmpty()) {
                    foreach ($states as $state) {
                        $stateData[] = [
                            'state_id' => $state->id,
                            'country_id' => $state->country_id,
                        ];
                    }
                }
            }
        }

        foreach ($cars as $key => $item) {
            $images = [];

            for ($i = 1; $i <= 2; $i++) {
                $images[] = $this->filePath(sprintf('cars/%s.jpg', rand(1, 105)));
            }

            for ($i = 1; $i <= 4; $i++) {
                $images[] = $this->filePath(sprintf('cars/car-interiors-%s.jpg', rand(1, 8)));
            }

            // Generate realistic sale price based on car brand
            $carName = $item['name'];
            $priceTier = $this->detectPriceTier($carName);
            $salePrice = $this->generateSalePrice($priceTier);

            // Generate year, mileage, and condition that are consistent with each other
            $year = $this->generateYearForTier($priceTier);
            $carAge = date('Y') - $year;
            $mileage = $this->generateMileageForAge($carAge);
            $condition = $this->generateConditionForAge($carAge);

            // Sale status - most available, some reserved
            $saleStatus = rand(1, 10) <= 8
                ? CarForSaleStatusEnum::AVAILABLE
                : CarForSaleStatusEnum::RESERVED;

            // Generate ownership history and warranty for sale listings
            $ownershipHistory = $this->generateOwnershipHistory($carAge);
            $warrantyInfo = $this->generateWarrantyInfo($year, $priceTier);

            // Assign location (city, state, and country) to the car
            // Generate random lat/lng near major US cities for map display
            [$randomLat, $randomLng] = $this->generateRandomLatLng();

            $locationData = [];
            if (! empty($cityIds)) {
                // If we have cities, randomly assign a city (which includes state and country)
                $location = $cityIds[array_rand($cityIds)];
                $locationData = [
                    'city_id' => $location['city_id'],
                    'state_id' => $location['state_id'],
                    'country_id' => $location['country_id'],
                    'address' => $this->generateRandomAddress(),
                    'latitude' => $randomLat,
                    'longitude' => $randomLng,
                ];
            } elseif (! empty($stateData)) {
                // If we only have states, assign a state with country
                $location = $stateData[array_rand($stateData)];
                $locationData = [
                    'city_id' => null,
                    'state_id' => $location['state_id'],
                    'country_id' => $location['country_id'],
                    'address' => $this->generateRandomAddress(),
                    'latitude' => $randomLat,
                    'longitude' => $randomLng,
                ];
            } else {
                // No location data, still generate an address
                $locationData = [
                    'address' => $this->generateRandomAddress(),
                    'latitude' => $randomLat,
                    'longitude' => $randomLng,
                ];
            }

            // 80% chance of assigning to vendor, 20% to admin
            $assignToVendor = ! empty($vendorIds) && rand(1, 10) <= 8;
            $vendorId = null;

            if ($assignToVendor) {
                $vendorId = $vendorIds[array_rand($vendorIds)];
                $authorId = $vendorId;
                $authorType = Customer::class;
            } else {
                $authorId = 1; // Admin user
                $authorType = User::class;
            }

            /**
             * @var Car $car
             */
            $car = Car::query()->forceCreate(
                [
                    ...$item,
                    ...$locationData,
                    'number_of_seats' => [4, 5, 7, 8][rand(0, 3)],
                    'number_of_doors' => [2, 4, 5][rand(0, 2)],
                    'is_featured' => $key % 2 == 0 ? 1 : 0,
                    'is_used' => $carAge > 0 ? 1 : 0,
                    'make_id' => $makeIds[rand(0, count($makeIds) - 1)],
                    'vin' => $this->generateVin(),
                    'mileage' => $mileage,
                    'is_for_sale' => true,
                    'sale_price' => $salePrice,
                    'condition' => $condition,
                    'sale_status' => $saleStatus,
                    'ownership_history' => $ownershipHistory,
                    'warranty_information' => $warrantyInfo,
                    'description' => $this->generateCarDescription($carName, $year, $condition, $priceTier),
                    'content' => file_get_contents(database_path('seeders/contents/car.html')),
                    'status' => CarStatusEnum::AVAILABLE,
                    'images' => $images,
                    'year' => $year,
                    'vehicle_type_id' => $vehicleTypeIds[rand(0, count($vehicleTypeIds) - 1)],
                    'fuel_type_id' => $fuelTypeIds[rand(0, count($fuelTypeIds) - 1)],
                    'transmission_id' => $transmissionTypeIds[rand(0, count($transmissionTypeIds) - 1)],
                    'moderation_status' => ModerationStatusEnum::APPROVED,
                    'author_id' => $authorId,
                    'author_type' => $authorType,
                    'vendor_id' => $vendorId,
                ],
            );

            $car->colors()->sync([$colorIds[rand(0, count($colorIds) - 1)]]);

            // Assign amenities based on car type and price range
            if (! empty($amenityIds)) {
                $assignedAmenities = $this->getAmenitiesForCar($car, $amenityIds);
                $car->amenities()->sync($assignedAmenities);
            }

            if ($faqIds->isNotEmpty()) {
                MetaBox::saveMetaBoxData(
                    $car,
                    'faq_ids',
                    $faqIds->random($faqIds->count() >= 5 ? 5 : 1)->all()
                );
            }
        }
    }

    public function generateVin(): string
    {
        $allowedChars = '0123456789ABCDEFGHJKLMNPRSTUVWXYZ';

        $vin = '';

        for ($i = 0; $i < 3; $i++) {
            $vin .= $allowedChars[rand(0, strlen($allowedChars) - 1)];
        }

        for ($i = 0; $i < 5; $i++) {
            $vin .= $allowedChars[rand(0, strlen($allowedChars) - 1)];
        }

        $vin .= rand(0, 9);

        for ($i = 0; $i < 8; $i++) {
            $vin .= $allowedChars[rand(0, strlen($allowedChars) - 1)];
        }

        return $vin;
    }

    /**
     * Get amenities for a car based on its characteristics
     */
    protected function getAmenitiesForCar(Car $car, array $amenityIds): array
    {
        // Define amenity categories by name patterns
        $basicAmenities = $this->getAmenitiesByNames($amenityIds, [
            'Bluetooth connectivity', 'USB ports', 'Air conditioning', 'Power windows',
            'Central locking', 'Keyless entry', 'Push-button start',
        ]);

        $comfortAmenities = $this->getAmenitiesByNames($amenityIds, [
            'Leather upholstery', 'Heated seats', 'Dual-zone climate control',
            'Premium sound system', 'Sunroof/Moonroof', 'Memory seats',
        ]);

        $techAmenities = $this->getAmenitiesByNames($amenityIds, [
            'Touchscreen display', 'Apple CarPlay', 'Android Auto', 'Navigation system',
            'Heads-up display', 'Digital instrument cluster', 'Voice control', 'Wireless charging',
        ]);

        $safetyAmenities = $this->getAmenitiesByNames($amenityIds, [
            'Adaptive cruise control', 'Lane departure warning', 'Blind spot monitoring',
            'Parking sensors', 'Backup camera', 'Automatic emergency braking', 'Cross-traffic alert',
        ]);

        $luxuryAmenities = $this->getAmenitiesByNames($amenityIds, [
            'Ventilated seats', 'Massage seats', 'Panoramic roof', 'Ambient lighting',
            '360-degree camera', 'Power tailgate', 'Heated mirrors', 'Auto-dimming mirrors',
        ]);

        $performanceAmenities = $this->getAmenitiesByNames($amenityIds, [
            'All-wheel drive', 'Sport mode', 'Paddle shifters', 'Adaptive suspension',
            'Electronic stability control', 'Traction control', 'Hill start assist',
        ]);

        $selectedAmenities = [];

        // Basic amenities for all cars (3-5 amenities)
        $selectedAmenities = array_merge(
            $selectedAmenities,
            $this->getRandomAmenities($basicAmenities, rand(3, 5))
        );

        // Add amenities based on sale price tier
        $price = $car->sale_price ?? 30000;
        if ($price >= 70000) {
            // Luxury cars ($70k+) - get premium amenities
            $selectedAmenities = array_merge(
                $selectedAmenities,
                $this->getRandomAmenities($luxuryAmenities, rand(4, 6)),
                $this->getRandomAmenities($techAmenities, rand(4, 6)),
                $this->getRandomAmenities($safetyAmenities, rand(3, 5)),
                $this->getRandomAmenities($performanceAmenities, rand(2, 4))
            );
        } elseif ($price >= 50000) {
            // Premium cars ($50k-$70k) - good amenities
            $selectedAmenities = array_merge(
                $selectedAmenities,
                $this->getRandomAmenities($comfortAmenities, rand(3, 5)),
                $this->getRandomAmenities($techAmenities, rand(3, 5)),
                $this->getRandomAmenities($safetyAmenities, rand(2, 4)),
                $this->getRandomAmenities($luxuryAmenities, rand(1, 3))
            );
        } elseif ($price >= 30000) {
            // Mid-range cars ($30k-$50k) - standard amenities
            $selectedAmenities = array_merge(
                $selectedAmenities,
                $this->getRandomAmenities($comfortAmenities, rand(2, 4)),
                $this->getRandomAmenities($techAmenities, rand(2, 4)),
                $this->getRandomAmenities($safetyAmenities, rand(1, 3))
            );
        } else {
            // Economy cars (under $30k) - basic amenities only
            $selectedAmenities = array_merge(
                $selectedAmenities,
                $this->getRandomAmenities($comfortAmenities, rand(1, 2)),
                $this->getRandomAmenities($techAmenities, rand(1, 2))
            );
        }

        // Add performance amenities for sport cars
        if (stripos($car->name, 'sport') !== false ||
            stripos($car->name, 'M ') !== false ||
            stripos($car->name, 'AMG') !== false ||
            stripos($car->name, 'RS') !== false ||
            stripos($car->name, 'GT') !== false) {
            $selectedAmenities = array_merge(
                $selectedAmenities,
                $this->getRandomAmenities($performanceAmenities, rand(2, 4))
            );
        }

        // Remove duplicates and return
        return array_unique($selectedAmenities);
    }

    /**
     * Get amenity IDs by their names
     */
    protected function getAmenitiesByNames(array $amenityIds, array $names): array
    {
        return CarAmenity::query()
            ->whereIn('name', $names)
            ->pluck('id')
            ->toArray();
    }

    /**
     * Get random amenities from a list
     */
    protected function getRandomAmenities(array $amenities, int $count): array
    {
        if (empty($amenities)) {
            return [];
        }

        $count = min($count, count($amenities));
        $randomKeys = array_rand($amenities, $count);

        if ($count === 1) {
            return [$amenities[$randomKeys]];
        }

        $result = [];
        foreach ($randomKeys as $key) {
            $result[] = $amenities[$key];
        }

        return $result;
    }

    /**
     * Detect price tier from car name based on brand
     */
    protected function detectPriceTier(string $carName): string
    {
        $supercarBrands = ['Ferrari', 'Lamborghini', 'McLaren', 'Bentley', 'Rolls-Royce', 'Aston Martin', 'Bugatti', 'Pagani', 'Koenigsegg'];
        foreach ($supercarBrands as $brand) {
            if (stripos($carName, $brand) !== false) {
                return 'supercar';
            }
        }

        // Check luxury sub-brands before generic brand match
        $luxuryPatterns = ['Mercedes-AMG', 'Mercedes-Maybach', 'Mercedes-Benz G550', 'BMW M4', 'BMW M5', 'BMW X7', 'BMW XM', 'Porsche 911', 'Porsche Cayenne Turbo', 'Porsche Taycan Turbo', 'Range Rover Sport', 'Maserati'];
        foreach ($luxuryPatterns as $pattern) {
            if (stripos($carName, $pattern) !== false) {
                return 'luxury';
            }
        }

        $premiumBrands = ['BMW', 'Mercedes', 'Lexus', 'Audi', 'Volvo', 'Genesis', 'Acura', 'Infiniti', 'Alfa Romeo', 'Cadillac', 'Lincoln', 'Jaguar', 'Land Rover', 'Porsche', 'Range Rover', 'Tesla', 'Lucid', 'Rivian', 'Polestar'];
        foreach ($premiumBrands as $brand) {
            if (stripos($carName, $brand) !== false) {
                return 'premium';
            }
        }

        // Sports car models from non-premium brands
        $sportPatterns = ['Corvette', 'Mustang GT', 'Challenger', 'Camaro SS', 'Supra', 'GT-R', 'Viper', 'MX-5'];
        foreach ($sportPatterns as $pattern) {
            if (stripos($carName, $pattern) !== false) {
                return 'sport';
            }
        }

        return 'economy';
    }

    /**
     * Generate realistic sale price based on tier
     */
    protected function generateSalePrice(string $tier): int
    {
        return match ($tier) {
            'supercar' => rand(180, 650) * 1000 + rand(0, 9) * 100,
            'luxury' => rand(75, 160) * 1000 + rand(0, 9) * 100,
            'premium' => rand(38, 78) * 1000 + rand(0, 9) * 100,
            'sport' => rand(35, 70) * 1000 + rand(0, 9) * 100,
            default => rand(18, 42) * 1000 + rand(0, 9) * 100,
        };
    }

    /**
     * Generate year appropriate for tier
     */
    protected function generateYearForTier(string $tier): int
    {
        return match ($tier) {
            'supercar', 'luxury' => rand(2020, 2025),
            'premium' => rand(2018, 2025),
            default => rand(2016, 2025),
        };
    }

    /**
     * Generate mileage consistent with car age
     */
    protected function generateMileageForAge(int $age): int
    {
        if ($age <= 0) {
            return rand(50, 2000);
        }

        $avgPerYear = rand(8000, 15000);

        return $age * $avgPerYear + rand(-3000, 3000);
    }

    /**
     * Generate condition consistent with car age
     */
    protected function generateConditionForAge(int $age): string
    {
        if ($age <= 1) {
            return Arr::random([CarConditionEnum::NEW, CarConditionEnum::LIKE_NEW]);
        }

        if ($age <= 3) {
            return Arr::random([CarConditionEnum::LIKE_NEW, CarConditionEnum::EXCELLENT]);
        }

        if ($age <= 5) {
            return Arr::random([CarConditionEnum::EXCELLENT, CarConditionEnum::GOOD]);
        }

        return Arr::random([CarConditionEnum::GOOD, CarConditionEnum::FAIR]);
    }

    /**
     * Generate ownership history text
     */
    protected function generateOwnershipHistory(int $age): string
    {
        if ($age <= 1) {
            return '1 owner, clean title. Vehicle purchased new from authorized dealer.';
        }

        $owners = min(rand(1, 2) + (int) ($age / 4), 4);
        $histories = [
            '1 owner' => 'Single owner, clean title. Well maintained with full service records.',
            '2 owners' => "{$owners} previous owners. Clean title, no accidents reported. Regular maintenance performed at authorized service center.",
            '3+ owners' => "{$owners} previous owners. Clean title. Complete service history available upon request.",
        ];

        if ($owners <= 1) {
            return $histories['1 owner'];
        }

        if ($owners <= 2) {
            return $histories['2 owners'];
        }

        return $histories['3+ owners'];
    }

    /**
     * Generate warranty information
     */
    protected function generateWarrantyInfo(int $year, string $tier): string
    {
        $currentYear = (int) date('Y');
        $age = $currentYear - $year;

        if ($age <= 2) {
            $remaining = max(1, 5 - $age);

            return match ($tier) {
                'supercar', 'luxury' => "Manufacturer warranty active. {$remaining} years remaining on comprehensive coverage. Extended warranty available.",
                'premium' => 'Factory warranty valid through ' . ($year + 5) . '. Covers powertrain and major components.',
                default => 'Remaining manufacturer warranty until ' . ($year + 3) . '. Powertrain coverage until ' . ($year + 5) . '.',
            };
        }

        return match ($tier) {
            'supercar', 'luxury' => 'Original warranty expired. Certified pre-owned extended warranty available through dealer.',
            'premium' => 'Factory warranty expired. Extended service contracts available.',
            default => 'Warranty expired. As-is sale with option to purchase third-party extended warranty.',
        };
    }

    /**
     * Generate a random address
     */
    protected function generateRandomLatLng(): array
    {
        // Major US city centers with slight random offset for realistic spread
        $cities = [
            [40.7128, -74.0060],   // New York
            [34.0522, -118.2437],  // Los Angeles
            [41.8781, -87.6298],   // Chicago
            [29.7604, -95.3698],   // Houston
            [33.4484, -112.0740], // Phoenix
            [29.4241, -98.4936],   // San Antonio
            [32.7157, -117.1611], // San Diego
            [32.7767, -96.7970],   // Dallas
            [37.7749, -122.4194], // San Francisco
            [47.6062, -122.3321], // Seattle
            [25.7617, -80.1918],   // Miami
            [39.7392, -104.9903], // Denver
            [38.9072, -77.0369],   // Washington DC
            [42.3601, -71.0589],   // Boston
            [36.1627, -86.7816],   // Nashville
        ];

        [$baseLat, $baseLng] = $cities[array_rand($cities)];

        // Add random offset within ~5km radius
        return [
            round($baseLat + (rand(-500, 500) / 10000), 7),
            round($baseLng + (rand(-500, 500) / 10000), 7),
        ];
    }

    protected function generateCarDescription(string $name, int $year, string $condition, string $tier): string
    {
        $descriptions = [
            "Well-maintained {$year} {$name} in {$condition} condition. Features premium interior, advanced safety systems, and smooth performance.",
            "This {$year} {$name} offers exceptional comfort and reliability. Meticulously cared for with complete service history available.",
            "Stunning {$year} {$name} with low mileage and pristine condition. Loaded with technology features and driver assistance systems.",
            "Beautiful {$year} {$name} ready for its next owner. Combines style, performance, and practicality in one package.",
            "Impressive {$year} {$name} featuring refined handling and a luxurious cabin. A perfect blend of power and elegance.",
            "Exceptional {$year} {$name} with a clean title and no accident history. Equipped with premium sound system and navigation.",
            "This {$year} {$name} delivers outstanding fuel efficiency without compromising on performance. Ideal for daily commuting and road trips.",
            "Pristine {$year} {$name} with all scheduled maintenance completed. Comes with remaining factory warranty coverage.",
        ];

        return $descriptions[array_rand($descriptions)];
    }

    protected function generateRandomAddress(): string
    {
        $streetNames = [
            'Oak', 'Maple', 'Cedar', 'Pine', 'Elm', 'Birch', 'Willow', 'Ash', 'Spruce', 'Cherry',
            'Main', 'First', 'Second', 'Third', 'Park', 'Washington', 'Jefferson', 'Madison', 'Lincoln',
            'Roosevelt', 'Wilson', 'Jackson', 'Grant', 'Harrison', 'Taylor', 'Johnson', 'Smith', 'Brown',
            'Miller', 'Davis', 'Jones', 'Wilson', 'Moore', 'Anderson', 'Thomas', 'Martin', 'Thompson',
            'White', 'Harris', 'Clark', 'Lewis', 'Walker', 'Hall', 'Allen', 'Young', 'King', 'Wright',
            'Hill', 'Green', 'Baker', 'Adams', 'Nelson', 'Carter', 'Mitchell', 'Roberts', 'Turner',
            'Phillips', 'Campbell', 'Parker', 'Evans', 'Edwards', 'Collins', 'Stewart', 'Morris',
            'Murphy', 'Rivera', 'Cook', 'Rogers', 'Morgan', 'Peterson', 'Cooper', 'Reed', 'Bailey',
            'Bell', 'Gomez', 'Kelly', 'Howard', 'Ward', 'Cox', 'Diaz', 'Richardson', 'Wood', 'Watson',
            'Brooks', 'Bennett', 'Gray', 'James', 'Reyes', 'Cruz', 'Hughes', 'Price', 'Myers', 'Long',
            'Foster', 'Sanders', 'Ross', 'Morales', 'Powell', 'Sullivan', 'Russell', 'Ortiz', 'Jenkins',
            'Gutierrez', 'Perry', 'Butler', 'Barnes', 'Fisher', 'Oren', 'Lake', 'River', 'Mountain',
        ];

        $streetTypes = [
            'Street', 'Avenue', 'Road', 'Boulevard', 'Drive', 'Lane', 'Court', 'Place', 'Way', 'Circle',
            'Trail', 'Parkway', 'Highway', 'Plaza', 'Terrace', 'Ridge', 'Pass', 'Point', 'View', 'Heights',
            'Cliffs', 'Landing', 'Grove', 'Gardens', 'Walk', 'Park', 'Hills', 'Valley', 'Creek', 'Meadows',
        ];

        $unitTypes = ['Suite', 'Apt', 'Unit', 'Floor', '#'];

        // Generate base address
        $number = rand(100, 99999);
        $name = $streetNames[array_rand($streetNames)];
        $type = $streetTypes[array_rand($streetTypes)];

        $address = $number . ' ' . $name . ' ' . $type;

        // Sometimes add a unit number (30% chance)
        if (rand(1, 10) <= 3) {
            $unitType = $unitTypes[array_rand($unitTypes)];
            $unitNumber = rand(1, 999);
            $address .= ' ' . $unitType . ' ' . $unitNumber;
        }

        return $address;
    }
}
