<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/http.php';

use MongoDB\BSON\Regex;

if ($_SERVER['REQUEST_METHOD'] !== 'GET') fail('Method not allowed', 405);

try {
    $filter = ['active' => ['$ne' => false]];

    $q = trim((string)($_GET['q'] ?? ''));
    if ($q !== '') {
        $rx = new Regex(preg_quote($q, '/'), 'i');
        $filter['$or'] = [['name' => $rx], ['description' => $rx], ['category' => $rx]];
    }
    $cat = trim((string)($_GET['category'] ?? ''));
    if ($cat !== '') $filter['category'] = $cat;

    $price = [];
    if (($_GET['min'] ?? '') !== '') $price['$gte'] = (int)round((float)$_GET['min'] * 100);
    if (($_GET['max'] ?? '') !== '') $price['$lte'] = (int)round((float)$_GET['max'] * 100);
    if ($price) $filter['price'] = $price;

    if (!empty($_GET['inStock'])) $filter['stock'] = ['$gt' => 0];

    $sorts = [
        'newest' => ['createdAt' => -1],
        'price_asc' => ['price' => 1],
        'price_desc' => ['price' => -1],
        'name' => ['name' => 1],
    ];
    $sort = $sorts[$_GET['sort'] ?? 'newest'] ?? $sorts['newest'];

    $products = db_find('products', $filter, ['sort' => $sort, 'limit' => 200]);

    $cats = [];
    foreach (db_find('products', ['active' => ['$ne' => false]], ['projection' => ['category' => 1]]) as $p) {
        if (!empty($p['category'])) $cats[$p['category']] = true;
    }
    $cats = array_keys($cats);
    sort($cats);

    json_out(['products' => $products, 'categories' => $cats, 'taxRate' => tax_rate(), 'serverTime' => time()]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    fail('Could not load products. Is MongoDB running?', 500);
}
