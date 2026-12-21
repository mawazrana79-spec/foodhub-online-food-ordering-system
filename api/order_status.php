<?php
/** Returns the live status of one order (used for auto-refresh tracking) */
require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json');

$u = current_user();
$id = (int)($_GET['id'] ?? 0);
if (!$u) { echo json_encode(['ok' => false]); exit; }

$o = fetch_one('SELECT id, status, updated_at FROM orders WHERE id = ? AND (user_id = ? OR ? = "admin" OR rider_id = ?)',
               [$id, $u['id'], $u['role'], $u['id']]);
echo json_encode($o ? ['ok' => true, 'status' => $o['status'], 'label' => status_label($o['status']), 'updated' => $o['updated_at']]
                    : ['ok' => false]);
