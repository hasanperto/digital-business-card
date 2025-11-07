<?php
require_once '../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

$link_id = intval($_POST['link_id'] ?? 0);
$card_id = intval($_POST['card_id'] ?? 0);

if ($link_id <= 0 || $card_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
    exit;
}

if (trackLinkClick($link_id, $card_id)) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Failed to track click']);
}
?>

