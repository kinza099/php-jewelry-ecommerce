<?php
/**
 * Application Configuration & Fine Jewelry Constants
 * Aurélia Fine Jewelry
 */

declare(strict_types=1);

define('APP_NAME', 'Aurélia Fine Jewelry');
define('APP_TAGLINE', 'Haute Joaillerie · Paris & New York');
define('APP_EMAIL', 'concierge@aureliajewelry.com');
define('APP_PHONE', '+1 (212) 555-0190');
define('CURRENCY_SYMBOL', '$');
define('FREE_INSURED_SHIPPING_THRESHOLD', 2500.00);
define('STANDARD_INSURED_SHIPPING_FEE', 45.00);

// Precious Metals & Karats
define('METAL_TYPES', [
    '18K Yellow Gold',
    '18K Rose Gold',
    'Platinum',
    'Sterling Silver',
]);

define('KARAT_OPTIONS', [
    '18K',
    '22K',
    '950 PT',
    '925 AG',
]);

define('GEMSTONE_TYPES', [
    'Diamond',
    'Emerald',
    'Sapphire',
    'Pearl',
    'Ruby',
]);

define('JEWELRY_CATEGORIES', [
    'Bridal & Engagement',
    'Rings',
    'Necklaces',
    'Earrings',
    'Bracelets',
]);

define('RING_SIZES', ['4', '4.5', '5', '5.5', '6', '6.5', '7', '7.5', '8', '8.5', '9']);
define('BRACELET_SIZES', ['6.0 in (Petite)', '6.5 in (Standard)', '7.0 in (Medium)', '7.5 in (Large)']);
define('NECKLACE_SIZES', ['16 in (Collar)', '18 in (Princess)', '20 in (Matinee)']);

define('ORDER_STATUSES', [
    'pending'          => 'Order Received',
    'crafting'         => 'In Atelier Crafting',
    'insured_shipping' => 'Insured Courier Transit',
    'delivered'        => 'Delivered',
    'cancelled'        => 'Cancelled',
]);

define('INQUIRY_STATUSES', [
    'new'       => 'New Inquiry',
    'reviewed'  => 'Reviewed',
    'scheduled' => 'Appointment Scheduled',
    'completed' => 'Completed',
]);
