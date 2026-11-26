<?php require_once __DIR__ . '/lib/config.php'; $store = htmlspecialchars(cfg('STORE_NAME', 'Northwind Goods')); ?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?= $store ?> – Admin Panel</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div id="loginView" class="login hidden">
  <h2>Admin Log-in</h2>
  <form id="loginForm"><input type="password" id="pw" placeholder="Password" required autofocus>
  <button class="btn" style="width:100%">Sign-in</button><p class="error" id="loginErr"></p></form>
</div>

<div id="app" class="admin hidden">
  <div style="display:grid;grid-template-columns:1fr auto 1fr;align-items:center">
    <h1 style="grid-column:2;grid-row:1;margin:0;text-align:center"><?= $store ?> Admin Panel</h1>
    <div style="grid-column:3;grid-row:1;justify-self:end"><a href="./" class="btn ghost sm" style="text-decoration:none">View shop</a> <button id="logout" class="btn ghost sm">Log out</button></div>
  </div>
  <div class="tabs"><button data-tab="products" class="on">Products</button><button data-tab="orders">Orders</button></div>

  <section id="tab-products">
    <button class="btn" id="newProduct">+ Add product</button>
    <table style="margin-top:12px"><thead><tr><th></th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th></th></tr></thead><tbody id="pBody"></tbody></table>
  </section>

  <section id="tab-orders" class="hidden">
    <table><thead><tr><th>Order</th><th>Date</th><th>Customer</th><th>Items</th><th>Total</th><th>Email</th><th>Status</th></tr></thead><tbody id="oBody"></tbody></table>
  </section>
</div>

<div id="pModal" class="modal hidden">
  <div class="modal-card">
    <h2 id="pTitle">Product</h2>
    <form id="pForm" class="pform">
      <input type="hidden" name="id">
      <label class="full">Name<input name="name" required></label>
      <label class="full">Description<textarea name="description" rows="3"></textarea></label>
      <label>Category<input name="category" placeholder="General"></label>
      <label>Image URL<input name="image" type="url" placeholder="https://…"></label>
      <label>Price ($)<input name="price" type="number" step="0.01" min="0" required></label>
      <label>Stock<input name="stock" type="number" step="1" min="0" required></label>
      <label class="full"><input name="active" type="checkbox" checked style="width:auto"> Visible in shop</label>
      <p class="error full" id="pErr"></p>
      <div class="row full"><button type="button" class="btn ghost" id="pCancel">Cancel</button><button class="btn">Save</button></div>
    </form>
  </div>
</div>
<script src="assets/js/admin.js"></script>
</body>
</html>
