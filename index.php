<?php require_once __DIR__ . '/lib/config.php'; $store = htmlspecialchars(cfg('STORE_NAME', 'Garage Market')); ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $store ?> – Shop</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="top" style="position: relative; justify-content: flex-end; gap: 1rem;">
  <a class="brand" href="./" style="position: absolute; left: 50%; transform: translateX(-50%);"><?= $store ?></a>
  <button id="cartBtn" class="cart-btn" aria-label="Open cart">Cart 🛒<span id="cartCount">0</span></button>
</header>

<main>
  <section class="filters" aria-label="Filters">
    <input id="q" type="search" placeholder="Search products…">
    <select id="sort">
      <option value="newest">Newest</option>
      <option value="price_asc">Price: low to high</option>
      <option value="price_desc">Price: high to low</option>
      <option value="name">Name A–Z</option>
    </select>
    <input id="min" type="number" min="0" step="1" placeholder="Min $">
    <input id="max" type="number" min="0" step="1" placeholder="Max $">
    <label class="chk"><input id="inStock" type="checkbox"> In stock only</label>
  </section>
  <p id="status" class="muted" role="status"></p>
  <div class="catalog-layout">
    <aside class="category-sidebar" aria-label="Product categories">
      <h2>Categories</h2>
      <div id="categoryList" class="category-options"></div>
    </aside>
    <section id="grid" class="grid" aria-label="Products"></section>
  </div>
</main>

<div id="overlay" class="overlay hidden"></div>
<aside id="drawer" class="drawer" aria-hidden="true">
  <div class="drawer-head"><h2>Your cart</h2><button id="closeCart" aria-label="Close">×</button></div>
  <div id="cartBody" class="drawer-body"></div>
  <div id="cartFoot" class="drawer-foot"></div>
</aside>

<div id="modal" class="modal hidden" role="dialog" aria-modal="true">
  <div class="modal-card">
    <div id="checkoutView">
      <h2>Checkout</h2>
      <form id="checkoutForm">
        <label>Full name<input name="name" required maxlength="120" autocomplete="name"></label>
        <label>Email<input name="email" type="email" required autocomplete="email"></label>
        <label>Phone (optional)<input name="phone" type="tel" autocomplete="tel"></label>
        <label>Shipping address<textarea name="address" rows="3" required autocomplete="street-address"></textarea></label>
        <label>Order notes (optional)<textarea name="notes" rows="2"></textarea></label>
        <input name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <div id="checkoutSummary" class="summary"></div>
        <p id="formError" class="error"></p>
        <div class="row">
          <button type="button" id="cancelCheckout" class="btn ghost">Back</button>
          <button type="submit" id="placeBtn" class="btn">Place order</button>
        </div>
      </form>
    </div>
    <div id="doneView" class="hidden">
      <h2>Thank you!</h2>
      <p>Your order <b id="doneNum"></b> has been placed. The store owner has been notified by email.</p>
      <button id="doneBtn" class="btn">Continue shopping</button>
    </div>
  </div>
</div>

<script>window.SHOP = { taxRate: <?= json_encode((float)cfg('TAX_RATE', '0.07')) ?> };</script>

<script src="assets/js/app.js"></script>
</body>
</html>
