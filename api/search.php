<?php
require_once dirname(__DIR__) . '/includes/config.php';

$q = trim((string)input('q', ''));
$results = [];
if (mb_strlen($q) >= 2) {
    $like = '%' . $q . '%';

    foreach (fetch_all(
        "SELECT p.id, p.name, p.price FROM products p JOIN stores s ON s.id = p.store_id
         WHERE p.is_active = 1 AND s.is_active = 1 AND p.name LIKE ? ORDER BY p.is_featured DESC LIMIT 3",
        [$like]
    ) as $row) {
        $results[] = ['type' => 'منتج', 'title' => $row['name'] . ' — ' . money($row['price']), 'url' => product_url($row['id'])];
    }
    foreach (fetch_all(
        "SELECT s.id, s.name, s.city FROM stores s JOIN sections sec ON sec.id = s.section_id
         WHERE s.is_active = 1 AND sec.is_active = 1 AND s.name LIKE ? LIMIT 2",
        [$like]
    ) as $row) {
        $results[] = ['type' => 'متجر', 'title' => $row['name'] . ' · ' . $row['city'], 'url' => store_url($row['id'])];
    }
    foreach (fetch_all(
        "SELECT a.id, a.title, a.price FROM ads a WHERE a.status = 'approved' AND a.title LIKE ? LIMIT 2",
        [$like]
    ) as $row) {
        $results[] = ['type' => 'إعلان', 'title' => $row['title'] . ' — ' . money($row['price']), 'url' => ad_url($row['id'])];
    }
}
json_response(['ok' => true, 'results' => array_slice($results, 0, 7)]);
