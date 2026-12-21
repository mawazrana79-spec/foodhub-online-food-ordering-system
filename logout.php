<?php
require_once __DIR__ . '/includes/functions.php';
$_SESSION = [];
session_destroy();
session_start();
flash('info', 'You have been logged out.');
redirect('login.php');
