<?php
declare(strict_types=1);

/* City Auctions — fixed site constants. Secrets live in config/secrets.php (git-ignored). */

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    exit('City Auctions needs PHP 8.1 or newer. In cPanel choose PHP 8.2 under "MultiPHP Manager".');
}

const SITE_NAME    = 'City Auctions';
const SITE_TAGLINE = 'The city\'s auction floor, online.';
const PER_PAGE     = 9;

/** Listing categories: slug => [label, icon] */
const CATEGORIES = [
    'vehicles'    => ['Cars & bakkies', 'fa-car-side'],
    'commercial'  => ['Trucks & commercial', 'fa-truck'],
    'motorcycles' => ['Motorcycles', 'fa-motorcycle'],
    'machinery'   => ['Machinery & plant', 'fa-tractor'],
    'office'      => ['Office & IT', 'fa-laptop'],
    'general'     => ['Household & general', 'fa-couch'],
];

/** Listing states shown to the public: slug => [label, css tone] */
const STATES = [
    'upcoming'    => ['Coming up', 'tone-wait'],
    'open'        => ['Open for offers', 'tone-go'],
    'under_offer' => ['Under offer', 'tone-hold'],
    'sold'        => ['Sold', 'tone-stop'],
];

/** Body types for vehicles: slug => label */
const BODY_TYPES = [
    'hatchback' => 'Hatchback',
    'sedan'     => 'Sedan',
    'suv'       => 'SUV',
    'bakkie'    => 'Bakkie',
    'van'       => 'Van or minibus',
    'truck'     => 'Truck',
    'trailer'   => 'Trailer',
    'bike'      => 'Motorcycle or scooter',
    'other'     => 'Other',
];

/** Parts of the day a visitor can ask to view a lot. The office confirms the exact time. */
const VIEW_SLOTS = [
    'morning'   => 'Morning',
    'midday'    => 'Midday',
    'afternoon' => 'Afternoon',
];

/** Enquiry kinds: slug => label */
const ENQUIRY_KINDS = [
    'enquiry'      => 'Question about a lot',
    'offer'        => 'Pre-auction offer request',
    'viewing'      => 'Viewing request',
    'cash_deal'    => 'Cash deal request',
    'registration' => 'Registration / deposit question',
    'invoice'      => 'Invoice request',
    'contact'      => 'General message',
];

const ENQUIRY_STATUSES = [
    'new'       => 'New',
    'in_review' => 'In review',
    'answered'  => 'Answered',
    'closed'    => 'Closed',
];

const USER_STATUSES = [
    'pending'   => 'Awaiting approval',
    'approved'  => 'Approved',
    'suspended' => 'Suspended',
];
