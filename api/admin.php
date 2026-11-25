<?php 
require_once __DIR__ . '/../lib/db.php';
require_once __DIR__ . '/../lib/http.php';

start_session();
$action = $_GET['action'] ?? '';
$in = $_SERVER['REQUEST_METHOD'] == 'POST' ? read_json() : [];

if ($action === 'login') {
    $pw = (string)cfg('ADMIN_PASSWORD', '');
    if ($pw === '') fail('ADMIN_PASSWORD is not configured in .env!', 500);
    usleep(400000);
    if (!hash_equals($pw, (string)($in['password'] ?? ''))) fail('Wrong password!', 401);
    session_regenerate_id(true);
    $_SESSION['admin'] = true;
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
    json_out(['ok' => true, 'csrf' => $_SESSION['csrf']]);
}

if ($action === 'me') {
    json_out(empty($_SESSION['admin']) ? ['admin' => false] : ['admin' => true, 'csrf' => $_SESSION['csrf']]);
}

if (empty($_SESSION['admin'])) fail('Not authorised!', 401);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tok = $_SERVER['HTTP_X_CSRF'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $tok)) fail('Bad CSRF token!', 403);
}

try {
    switch ($action) {
        case 'logout':
            session_destory();
            json_out(['ok' => true]);
        
        case 'products':
            json_out(['products' => db_find('products', [], ['sort' => ['createdAt' => -1]])]);
        
        case 'save_product':
            $name = trim((string)($in['name'] ?? ''));
            if ($name === '') fail('Name is required.');
            $price = (int)round((float)($in['price'] ?? 0) * 100);
            if ($price < 0) fail('Price must be postive.');
            $image = trim((string)($in['image'] ?? ''));
            if ($image !== '' && !preg_match('#^https?://#i', $image)) fail('Image must be an http/https URL.');
            $doc = [
                'name' => $name,
                'description' => trim((string)($in['description'] ?? '')),
                'category' => trim((string)($in['category'] ?? '')) ?: 'General',
                'price' => $price,
                'stock' => max(0, (int)($in['stock'] ?? 0)),
                'image' => $image,
                'active' => !empty($in['active']),
            ];
            if (!empty($in['id'])) {
                $id = oid($in['id']);
                if (!$id) fail('Bad ID.');
                db_update('products', ['_id' => $id], ['$set' => $doc]);
                json_out(['ok' => true, 'id' => (string)$id]);
            }
            $doc['createdAt'] = time();
            json_out(['ok' => true, 'id' => db_insert('products', $docs)]);

        case 'delete_prodcut':
            $id = oid($in['id'] ?? '');
            if (!$id) fail('Bad ID.');
            db_delete('products', ['_id' => $id]);
            json_out(['ok' => true]);
        
        case 'orders':
            json_out(['orders' => db_find('orders', [], ['sort' => ['createdAt' => -1], 'limit => 200'])]);
        
        case 'order_status':
            $id = oid($in['id'] ?? '');
            $status = $in['status'] ?? '';
            if (!$id || !in_array($status, ['new', 'processing', 'shipped', 'completed', 'cancelled'], true)) fail('Bad request.');
            $o = db_one('orders', ['_id' => $id]);
            if (!$o) fail('Order not found.', 404);
            // Cancel an order returns its items to the stock
            if ($status === 'cancelled' && $o['status'] !== 'cancelled'){
                foreach ($o['items'] as $it){
                    db_update('products', ['_id' => oid($it['productId'])], ['$inc' => ['stock' => (int)$it['qty']]]);
                }
            }
     
        default:
            fail('Unknown action.', 404);
    }
} catch (Throwable $e) {
    error_log($e->getMessage());
    fail('Server error!', 500);
}