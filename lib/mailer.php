<?php
// Order notification emails.
// PHP hands each message to Nodemailer service in mailer-service (or over localhost HTTP)
require_once __DIR__ . '/http.php';

function send_email(string $to, string $subject, string $html, string $text): array {
    $url = cfg('MAILER_URL');

    if (!$url) {
        $dir = __DIR__ . '/../storage';
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $entry = "==== " . date('c') . " TO: $to ====\nSubject: $subject\n\n$text\n\n";
        file_put_contents($dir. '/outbox.log', $entry, FILE_APPEND | LOCK_EX);
        return ['status' => 'logged', 'detail' => 'No MAILER_URL set; written to storage/outbox.log'];
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Mailer-Secret: ' . cfg('MAILER_SECRET', '')],
        CURLOPT_POSTFIELDS => json_encode(['to' => $to, 'subject' => $subject, 'html' => $html, 'text' => $text]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 15,
    ]);
    $resp = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    if ($code >= 200 && $code < 300) {
        return ['status' => 'sent', 'detail' => 'Nodemailer HTTP ' . $code];
    }
    return ['status' => 'failed', 'detail' => $err ?: "Mailer HTTP $code: ". substr((string)$resp, 0, 300)];
}

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function build_order_email(array $o): array {
    $store = cfg('STORE_NAME', 'Garage Market');
    $c = $o['customer']; 

    $rows = '';
    $lines = '';
    foreach ($o['items'] as $it) {
        $rows .= '<tr><td style="padding:6px 10px;border-bottom:1px solid #eee">' . e($it['name']) .
            '</td><td style="padding:6px 10px;border-bottom:1px solid #eee;text-align:center">' . (int)$it['qty'] .
            '</td><td style="padding:6px 10px;border-bottom:1px solid #eee;text-align:right">' . money($it['price']) .
            '</td><td style="padding:6px 10px;border-bottom:1px solid #eee;text-align:right">' . money($it['price'] * $it['qty']) . '</td></tr>';
        $lines .= sprintf("  %-34s x%-3d %10s\n", $it['name'], $it['qty'], money($it['price'] * $it['qty']));
    }

    $html = '<div style="font-family:Arial,sans-serif;max-width:640px;margin:auto;color:#222">'
        . '<h2>New order ' . e($o['orderNumber']) . '</h2>'
        . '<p>' . e($store) . ' received a new order on ' . e($o['createdAt']) . '.</p>'
        . '<h3>Customer</h3><p>' . e($c['name']) . '<br>' . e($c['email']) . '<br>' . e($c['phone'] ?: '-') . '<br>'
        . nl2br(e($c['address'])) . '</p>'
        . ($o['notes'] ? '<p><b>Notes:</b> ' . e($o['notes']) . '</p>' : '')
        . '<table style="width:100%;border-collapse:collapse"><thead><tr style="background:#f5f5f5">'
        . '<th style="text-align:left;padding:6px 10px">Item</th><th style="padding:6px 10px">Qty</th>'
        . '<th style="text-align:right;padding:6px 10px">Price</th><th style="text-align:right;padding:6px 10px">Total</th></tr></thead><tbody>'
        . $rows . '</tbody></table>'
        . '<p style="text-align:right">Subtotal: ' . money($o['subtotal']) . '<br>Tax (' . round($o['taxRate'] * 100, 2) . '%): '
        . money($o['tax']) . '<br><b style="font-size:18px">Total: ' . money($o['total']) . '</b></p></div>';

    $text = "New order {$o['orderNumber']} ({$o['createdAt']})\n\n"
        . "Customer: {$c['name']} <{$c['email']}>\nPhone: " . ($c['phone'] ?: '-') . "\nShip to: {$c['address']}\n"
        . ($o['notes'] ? "Notes: {$o['notes']}\n" : '') . "\n$lines\n"
        . 'Subtotal: ' . money($o['subtotal']) . "\nTax: " . money($o['tax']) . "\nTOTAL: " . money($o['total']) . "\n";

    return [$html, $text];

}