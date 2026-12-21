<?php
require_once __DIR__ . '/functions.php';
$__u = current_user();
$__page = basename($_SERVER['SCRIPT_NAME']);
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(($pageTitle ?? 'Order food online') . ' | ' . APP_NAME) ?></title>
<meta name="description" content="FoodHub - order food online from the best restaurants near you with live order tracking.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<meta name="csrf" content="<?= csrf_token() ?>">
<script>window.FH_BASE = <?= json_encode(BASE_URL) ?>;</script>
</head>
<body>
<header class="topbar">
  <div class="container nav">
    <a class="logo" href="<?= url('index.php') ?>"><span class="logo-mark">🍔</span>Food<b>Hub</b></a>
    <button class="nav-toggle" aria-label="Menu" onclick="document.body.classList.toggle('nav-open')">☰</button>
    <nav class="nav-links">
      <a href="<?= url('index.php') ?>" class="<?= $__page === 'index.php' ? 'active' : '' ?>">Home</a>
      <a href="<?= url('restaurants.php') ?>" class="<?= in_array($__page, ['restaurants.php', 'restaurant.php']) ? 'active' : '' ?>">Restaurants</a>
      <?php if ($__u): ?>
        <a href="<?= url('orders.php') ?>" class="<?= in_array($__page, ['orders.php', 'order.php']) ? 'active' : '' ?>">My Orders</a>
        <?php if ($__u['role'] !== 'customer'): ?>
          <a href="<?= url(home_for_role($__u['role'])) ?>">Dashboard</a>
        <?php endif; ?>
      <?php endif; ?>
    </nav>
    <div class="nav-actions">
      <a class="cart-btn" href="<?= url('cart.php') ?>">🛒 <span id="cart-count" class="pill"><?= cart_count() ?></span></a>
      <?php if ($__u): ?>
        <div class="user-menu">
          <button class="avatar" onclick="this.parentNode.classList.toggle('open')"><?= e(mb_strtoupper(mb_substr($__u['name'], 0, 1))) ?></button>
          <div class="dropdown">
            <div class="dd-head"><b><?= e($__u['name']) ?></b><small><?= e($__u['email']) ?></small></div>
            <a href="<?= url('profile.php') ?>">👤 My Profile</a>
            <a href="<?= url('orders.php') ?>">📦 My Orders</a>
            <a href="<?= url('logout.php') ?>">🚪 Logout</a>
          </div>
        </div>
      <?php else: ?>
        <a class="btn btn-ghost" href="<?= url('login.php') ?>">Login</a>
        <a class="btn btn-primary" href="<?= url('register.php') ?>">Sign up</a>
      <?php endif; ?>
    </div>
  </div>
</header>
<main>
<div class="container flash-wrap"><?= show_flash() ?></div>
