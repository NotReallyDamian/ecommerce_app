<?php
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/http.php';
require_once __DIR__ . '/../lib/mailer.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Method not allowed', 405);

$in = read_json();

// Honeypot field: real users never fill this in.
if (!empty($in['website'])) json_out(['ok' => true, 'orderNumber' => 'ORD-IGNORED']);

$c = $in['customer'] ?? [];
$customer = [
    'name' => trim((string)($c['name'] ?? '')),
    'email' => trim((string)($c['email'] ?? '')),
    'phone' => trim((string)($c['phone'] ?? '')),
    'address' => trim((string)($c['address'] ?? '')),
];
$notes = trim((string)($in['notes'] ?? ''));

if ($customer['name'] === '' || mb_strlen($customer['name']) > 120) fail('Please enter your name.');
if (!filter_var($customer['email'], FILTER_VALIDATE_EMAIL)) fail('Please enter a valid email address.');
if ($customer['address'] === '' || mb_strlen($customer['address']) > 500) fail('Please enter a shipping address.');
if (mb_strlen($notes) > 1000) fail('Notes are too long.');

$cart = $in['items'] ?? [];
if (!is_array($cart) || !count($cart) || count($cart) > 50) fail('Your cart is empty.');

// Merge duplicate lines and validate quantities.
$wanted = [];
foreach ($cart as $line) {
    $id = (string)($line['id'] ?? '');
    $qty = (int)($line['qty'] ?? 0);
    if (!oid($id) || $qty < 1 || $qty > 99) fail('Invalid cart contents.');
    $wanted[$id] = ($wanted[$id] ?? 0) + $qty;
}

try {
    // Prices and names always come from the database, never from the browser.
    $items = [];
    foreach ($wanted as $id => $qty) {
        $p = db_one('products', ['_id' => oid($id), 'active' => ['$ne' => false]]);
        if (!$p) fail('A product in your cart is no longer available.', 409);
        $items[] = ['productId' => $id, 'name' => $p['name'], 'price' => (int)$p['price'], 'qty' => $qty];
    }

    // Reserve stock atomically, one product at a time. Roll back if any line fails.
    $reserved = [];
    foreach ($items as $it) {
        $matched = db_update(
            'products',
            ['_id' => oid($it['productId']), 'stock' => ['$gte' => $it['qty']]],
            ['$inc' => ['stock' => -$it['qty']]]
        );
        if ($matched < 1) {
            foreach ($reserved as $r) {
                db_update('products', ['_id' => oid($r['productId'])], ['$inc' => ['stock' => $r['qty']]]);
            }
            fail('Sorry, "' . $it['name'] . '" does not have enough stock for your order.', 409);
        }
        $reserved[] = $it;
    }

    $subtotal = 0;
    foreach ($items as $it) $subtotal += $it['price'] * $it['qty'];
    $rate = tax_rate();
    $tax = (int)round($subtotal * $rate);

    $order = [
        'orderNumber' => 'ORD-' . date('ymd') . '-' . strtoupper(bin2hex(random_bytes(3))),
        'customer' => $customer,
        'notes' => $notes,
        'items' => $items,
        'subtotal' => $subtotal,
        'taxRate' => $rate,
        'tax' => $tax,
        'total' => $subtotal + $tax,
        'status' => 'new',
        'createdAt' => date('Y-m-d H:i:s'),
        'email' => ['status' => 'pending'],
    ];
    $orderId = db_insert('orders', $order);

    // Notify the owner immediately. A mail failure must not lose the order.
    $adminEmail = cfg('ADMIN_EMAIL', 'owner@example.com');
    [$html, $text] = build_order_email($order);
    $res = send_email($adminEmail, "New order {$order['orderNumber']} - " . money($order['total']), $html, $text);
    db_update('orders', ['_id' => oid($orderId)], ['$set' => ['email' => $res]]);

    if (cfg('SEND_CUSTOMER_COPY', 'false') === 'true') {
        send_email($customer['email'], 'Your order ' . $order['orderNumber'], $html, $text);
    }

    json_out([
        'ok' => true,
        'orderNumber' => $order['orderNumber'],
        'subtotal' => $subtotal,
        'tax' => $tax,
        'total' => $order['total'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    fail('We could not place your order. Please try again.', 500);
}
