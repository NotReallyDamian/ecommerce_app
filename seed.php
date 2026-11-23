<?php
// Run once from the command line:  php seed.php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
require_once __DIR__ . '/lib/db.php';

db_create_index('products', ['category' => 1]);
db_create_index('products', ['price' => 1]);
db_create_index('orders', ['createdAt' => -1]);
db_create_index('orders', ['orderNumber' => 1], ['unique' => true]);

if (db_count('products') > 0) { echo "Products already exist; skipping sample data.\n"; exit; }

$img = fn($seed) => "https://picsum.photos/seed/$seed/600/450";
$items = [
    ['Ceramic Pour-Over Set', 'Hand-glazed dripper and carafe for a clean, bright cup.', 'Kitchen', 4800, 14, 'pourover'],
    ['Walnut Cutting Board', 'End-grain walnut board with juice groove. Oiled and ready to use.', 'Kitchen', 6500, 8, 'board'],
    ['Linen Apron', 'Washed linen, adjustable neck strap, two deep pockets.', 'Kitchen', 3400, 25, 'apron'],
    ['Merino Wool Beanie', 'Soft, itch-free merino in a classic rib knit.', 'Apparel', 2800, 40, 'beanie'],
    ['Canvas Tote Bag', 'Heavy 16 oz canvas with reinforced handles.', 'Apparel', 2200, 3, 'tote'],
    ['Organic Cotton Tee', 'Midweight tee, pre-washed for a lived-in feel.', 'Apparel', 2600, 0, 'tee'],
    ['Soy Candle – Cedar', 'Slow-burning 40 hour candle with cedar and smoke notes.', 'Home', 2400, 30, 'candle'],
    ['Brass Desk Lamp', 'Adjustable arm lamp with warm, dimmable light.', 'Home', 8900, 6, 'lamp'],
    ['Wool Throw Blanket', 'Oversized herringbone throw woven from recycled wool.', 'Home', 11000, 10, 'blanket'],
    ['Leather Notebook', 'Refillable A5 cover with 120 dot-grid pages.', 'Stationery', 3900, 18, 'notebook'],
    ['Fountain Pen', 'Steel nib, brass body, smooth everyday writer.', 'Stationery', 5400, 12, 'pen'],
    ['Desk Plant Pot', 'Matte stoneware planter with drainage tray.', 'Home', 1800, 22, 'planter'],
];
$t = time();
foreach ($items as $i => [$n, $d, $c, $p, $s, $seed]) {
    db_insert('products', ['name' => $n, 'description' => $d, 'category' => $c, 'price' => $p,
        'stock' => $s, 'image' => $img($seed), 'active' => true, 'createdAt' => $t - $i * 60]);
}
echo "Seeded " . count($items) . " products.\n";
