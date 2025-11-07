<?php
require_once '../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

$card_id = $_POST['card_id'] ?? 0;

if ($card_id > 0 && function_exists('trackVCardDownload')) {
    trackVCardDownload($card_id);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
}
?>

