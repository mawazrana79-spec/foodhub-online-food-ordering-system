<?php
/* Shared layout for Admin and Rider panels (sidebar + content) */
require_once __DIR__ . '/functions.php';
$__u = current_user();
$__page = basename($_SERVER['SCRIPT_NAME']);
$__area = $panelArea ?? 'admin';
$__menu = $__area === 'admin' ? [
    'index.php'       => ['📊', 'Dashboard'],
    'orders.php'      => ['🧾', 'Orders'],
    'restaurants.php' => ['🏪', 'Restaurants'],
    'menu.php'        => ['🍕', 'Menu Items'],
    'categories.php'  => ['🗂️', 'Categories'],
    'coupons.php'     => ['🎟️', 'Coupons'],
    'users.php'       => ['👥', 'Users & Riders'],
    'reviews.php'     => ['⭐', 'Reviews'],
    'reports.php'     => ['📈', 'Sales Reports'],
] : [
    'index.php'   => ['🛵', 'My Deliveries'],
    'history.php' => ['📜', 'Delivery History'],
];
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e(($pageTitle ?? 'Dashboard') . ' | ' . APP_NAME . ' ' . ucfirst($__area)) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= url('assets/css/style.css') ?>">
<meta name="csrf" content="<?= csrf_token() ?>">
<script>window.FH_BASE = <?= json_encode(BASE_URL) ?>;</script>
</head>
<body class="panel">
<aside class="sidebar">
  <a class="logo light" href="<?= url($__area . '/index.php') ?>"><span class="logo-mark">🍔</span>Food<b>Hub</b></a>
  <div class="side-role"><?= $__area === 'admin' ? 'Admin Panel' : 'Rider Panel' ?></div>
  <nav>
    <?php foreach ($__menu as $file => [$icon, $label]): ?>
      <a href="<?= url($__area . '/' . $file) ?>" class="<?= $__page === $file ? 'active' : '' ?>"><span><?= $icon ?></span><?= $label ?></a>
    <?php endforeach; ?>
    <a href="<?= url('index.php') ?>"><span>🌐</span>View Website</a>
    <a href="<?= url('logout.php') ?>"><span>🚪</span>Logout</a>
  </nav>
</aside>
<div class="panel-main">
  <div class="panel-top">
    <button class="nav-toggle dark" onclick="document.body.classList.toggle('side-open')">☰</button>
    <h1><?= e($pageTitle ?? 'Dashboard') ?></h1>
    <div class="panel-user"><span class="avatar"><?= e(mb_strtoupper(mb_substr($__u['name'], 0, 1))) ?></span><div><b><?= e($__u['name']) ?></b><small><?= e(ucfirst($__u['role'])) ?></small></div></div>
  </div>
  <div class="panel-body">
  <?= show_flash() ?>
