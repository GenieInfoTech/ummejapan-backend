<?php

return [
    [
        'name' => 'Car Manager',
        'flag' => 'car-manager.index',
    ],

    /**
     * Cars
     */
    [
        'name' => 'Cars',
        'flag' => 'car-manager.cars.index',
        'parent_flag' => 'car-manager.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.cars.create',
        'parent_flag' => 'car-manager.cars.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.cars.edit',
        'parent_flag' => 'car-manager.cars.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.cars.destroy',
        'parent_flag' => 'car-manager.cars.index',
    ],

    /**
     * Customers
     */
    [
        'name' => 'Customers',
        'flag' => 'car-manager.customers.index',
        'parent_flag' => 'car-manager.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.customers.create',
        'parent_flag' => 'car-manager.customers.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.customers.edit',
        'parent_flag' => 'car-manager.customers.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.customers.destroy',
        'parent_flag' => 'car-manager.customers.index',
    ],

    /**
     * Bookings
     */
    [
        'name' => 'Bookings',
        'flag' => 'car-manager.bookings.index',
        'parent_flag' => 'car-manager.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.bookings.create',
        'parent_flag' => 'car-manager.bookings.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.bookings.edit',
        'parent_flag' => 'car-manager.bookings.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.bookings.destroy',
        'parent_flag' => 'car-manager.bookings.index',
    ],

    /**
     * Invoices
     */
    [
        'name' => 'Invoices',
        'flag' => 'car-manager.invoices.index',
        'parent_flag' => 'car-manager.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.invoices.create',
        'parent_flag' => 'car-manager.invoices.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.invoices.edit',
        'parent_flag' => 'car-manager.invoices.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.invoices.destroy',
        'parent_flag' => 'car-manager.invoices.index',
    ],

    /**
     * Reviews
     */
    [
        'name' => 'Reviews',
        'flag' => 'car-manager.reviews.index',
        'parent_flag' => 'car-manager.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.reviews.edit',
        'parent_flag' => 'car-manager.reviews.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.reviews.destroy',
        'parent_flag' => 'car-manager.reviews.index',
    ],

    /**
     * Coupons
     */
    [
        'name' => 'Coupons',
        'flag' => 'car-manager.coupons.index',
        'parent_flag' => 'car-manager.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.coupons.create',
        'parent_flag' => 'car-manager.coupons.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.coupons.edit',
        'parent_flag' => 'car-manager.coupons.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.coupons.destroy',
        'parent_flag' => 'car-manager.coupons.index',
    ],

    /**
     * Taxes
     */
    [
        'name' => 'Taxes',
        'flag' => 'car-manager.taxes.index',
        'parent_flag' => 'car-manager.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.taxes.create',
        'parent_flag' => 'car-manager.taxes.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.taxes.edit',
        'parent_flag' => 'car-manager.taxes.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.taxes.destroy',
        'parent_flag' => 'car-manager.taxes.index',
    ],

    [
        'name' => 'Car Attributes',
        'flag' => 'car-manager.attributes.index',
    ],

    /**
     * Car Makes
     */
    [
        'name' => 'Car Makes',
        'flag' => 'car-manager.car-makes.index',
        'parent_flag' => 'car-manager.attributes.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.car-makes.create',
        'parent_flag' => 'car-manager.car-makes.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.car-makes.edit',
        'parent_flag' => 'car-manager.car-makes.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.car-makes.destroy',
        'parent_flag' => 'car-manager.car-makes.index',
    ],

    /**
     * Car Types
     */
    [
        'name' => 'Car Types',
        'flag' => 'car-manager.car-types.index',
        'parent_flag' => 'car-manager.attributes.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.car-types.create',
        'parent_flag' => 'car-manager.car-types.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.car-types.edit',
        'parent_flag' => 'car-manager.car-types.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.car-types.destroy',
        'parent_flag' => 'car-manager.car-types.index',
    ],

    /**
     * Car Transmissions
     */
    [
        'name' => 'Car Transmissions',
        'flag' => 'car-manager.car-transmissions.index',
        'parent_flag' => 'car-manager.attributes.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.car-transmissions.create',
        'parent_flag' => 'car-manager.car-transmissions.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.car-transmissions.edit',
        'parent_flag' => 'car-manager.car-transmissions.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.car-transmissions.destroy',
        'parent_flag' => 'car-manager.car-transmissions.index',
    ],

    /**
     * Car Fuels
     */
    [
        'name' => 'Car Fuels',
        'flag' => 'car-manager.car-fuels.index',
        'parent_flag' => 'car-manager.attributes.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.car-fuels.create',
        'parent_flag' => 'car-manager.car-fuels.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.car-fuels.edit',
        'parent_flag' => 'car-manager.car-fuels.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.car-fuels.destroy',
        'parent_flag' => 'car-manager.car-fuels.index',
    ],

    /**
     * Car Colors
     */
    [
        'name' => 'Car Colors',
        'flag' => 'car-manager.car-colors.index',
        'parent_flag' => 'car-manager.attributes.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.car-colors.create',
        'parent_flag' => 'car-manager.car-colors.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.car-colors.edit',
        'parent_flag' => 'car-manager.car-colors.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.car-colors.destroy',
        'parent_flag' => 'car-manager.car-colors.index',
    ],

    /**
     * Maintenance History
     */
    [
        'name' => 'Car Maintenance History',
        'flag' => 'car-manager.car-maintenance-histories.index',
        'parent_flag' => 'car-manager.attributes.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.car-maintenance-histories.create',
        'parent_flag' => 'car-manager.car-maintenance-histories.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.car-maintenance-histories.edit',
        'parent_flag' => 'car-manager.car-maintenance-histories.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.car-maintenance-histories.destroy',
        'parent_flag' => 'car-manager.car-maintenance-histories.index',
    ],

    /**
     * Car Tags
     */
    [
        'name' => 'Car Tags',
        'flag' => 'car-manager.car-tags.index',
        'parent_flag' => 'car-manager.attributes.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.car-tags.create',
        'parent_flag' => 'car-manager.car-tags.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.car-tags.edit',
        'parent_flag' => 'car-manager.car-tags.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.car-tags.destroy',
        'parent_flag' => 'car-manager.car-tags.index',
    ],

    /**
     * Car Categories
     */
    [
        'name' => 'Car Categories',
        'flag' => 'car-manager.car-categories.index',
        'parent_flag' => 'car-manager.attributes.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.car-categories.create',
        'parent_flag' => 'car-manager.car-categories.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.car-categories.edit',
        'parent_flag' => 'car-manager.car-categories.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.car-categories.destroy',
        'parent_flag' => 'car-manager.car-categories.index',
    ],

    /**
     * Car Type
     */
    [
        'name' => 'Car Types',
        'flag' => 'car-manager.car-types.index',
        'parent_flag' => 'car-manager.attributes.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.car-types.create',
        'parent_flag' => 'car-manager.car-types.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.car-types.edit',
        'parent_flag' => 'car-manager.car-types.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.car-types.destroy',
        'parent_flag' => 'car-manager.car-types.index',
    ],

    /**
     * Car Amenities
     */
    [
        'name' => 'Car Amenities',
        'flag' => 'car-manager.car-amenities.index',
        'parent_flag' => 'car-manager.attributes.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.car-amenities.create',
        'parent_flag' => 'car-manager.car-amenities.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.car-amenities.edit',
        'parent_flag' => 'car-manager.car-amenities.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.car-amenities.destroy',
        'parent_flag' => 'car-manager.car-amenities.index',
    ],

    /**
     * Car Transmission
     */
    [
        'name' => 'Car Transmissions',
        'flag' => 'car-manager.car-transmissions.index',
        'parent_flag' => 'car-manager.attributes.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.car-transmissions.create',
        'parent_flag' => 'car-manager.car-transmissions.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.car-transmissions.edit',
        'parent_flag' => 'car-manager.car-transmissions.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.car-transmissions.destroy',
        'parent_flag' => 'car-manager.car-transmissions.index',
    ],

    /**
     * Car Fuel Type
     */
    [
        'name' => 'Car Fuels',
        'flag' => 'car-manager.car-fuels.index',
        'parent_flag' => 'car-manager.attributes.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.car-fuels.create',
        'parent_flag' => 'car-manager.car-fuels.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.car-fuels.edit',
        'parent_flag' => 'car-manager.car-fuels.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.car-fuels.destroy',
        'parent_flag' => 'car-manager.car-fuels.index',
    ],

    /**
     * Service
     */
    [
        'name' => 'Services',
        'flag' => 'car-manager.services.index',
        'parent_flag' => 'car-manager.index',
    ],
    [
        'name' => 'Create',
        'flag' => 'car-manager.services.create',
        'parent_flag' => 'car-manager.services.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.services.edit',
        'parent_flag' => 'car-manager.services.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.services.destroy',
        'parent_flag' => 'car-manager.services.index',
    ],

    /**
     * Booking Reports
     */
    [
        'name' => 'Booking Reports',
        'flag' => 'car-manager.booking.reports.index',
        'parent_flag' => 'car-manager.index',
    ],

    /**
     * Booking Calendar
     */
    [
        'name' => 'Booking Calendar',
        'flag' => 'car-manager.booking.calendar.index',
        'parent_flag' => 'car-manager.index',
    ],

    /**
     * Messages
     */
    [
        'name' => 'Messages',
        'flag' => 'car-manager.message.index',
        'parent_flag' => 'car-manager.index',
    ],
    [
        'name' => 'Edit',
        'flag' => 'car-manager.message.edit',
        'parent_flag' => 'car-manager.message.index',
    ],
    [
        'name' => 'Delete',
        'flag' => 'car-manager.message.destroy',
        'parent_flag' => 'car-manager.message.index',
    ],
];
