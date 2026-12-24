<?php
declare(strict_types=1);

/** @return array<string, string>|null */
function validatedListingDetails(array $input): ?array
{
    foreach (['title', 'location', 'description', 'type', 'listing_type', 'price'] as $field) {
        if (!isset($input[$field]) || !is_string($input[$field])) return null;
    }
    $title = trim($input['title']);
    $location = trim($input['location']);
    $description = trim($input['description']);
    $type = $input['type'];
    $listingType = $input['listing_type'];
    $price = filter_var($input['price'], FILTER_VALIDATE_FLOAT);
    if ($title === '' || strlen($title) > 180
        || $location === '' || strlen($location) > 255
        || $description === '' || strlen($description) > 10000
        || !in_array($type, ['house', 'apartment', 'condo', 'land'], true)
        || !in_array($listingType, ['sale', 'rent'], true)
        || $price === false || !is_finite($price) || $price < 0.01 || $price > 9999999999.99) {
        return null;
    }
    return [
        'title' => $title,
        'location' => $location,
        'description' => $description,
        'type' => $type,
        'listing_type' => $listingType,
        'price' => number_format($price, 2, '.', ''),
    ];
}
