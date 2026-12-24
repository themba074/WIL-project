<?php
declare(strict_types=1);

/** @return array<int, array<int, array<string, mixed>>> */
function reviewHistoryForListings(PDO $db, array $properties): array
{
    if ($properties === []) return [];
    $ids = array_map(static fn (array $property): int => (int) $property['id'], $properties);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $statement = $db->prepare(
        "SELECT r.property_id, r.decision, r.reason, r.reviewed_at, u.username AS reviewer
         FROM property_reviews r INNER JOIN users u ON u.id = r.reviewer_id
         WHERE r.property_id IN ($placeholders)
         ORDER BY r.reviewed_at DESC, r.id DESC"
    );
    $statement->execute($ids);
    $history = [];
    foreach ($statement->fetchAll() as $review) {
        $history[(int) $review['property_id']][] = $review;
    }
    return $history;
}
