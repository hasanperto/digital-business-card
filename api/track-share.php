<?php
require_once '../config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

$card_id = $_POST['card_id'] ?? 0;
$platform = $_POST['platform'] ?? 'unknown';

if ($card_id > 0 && function_exists('trackSocialShare')) {
    trackSocialShare($card_id, $platform);
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
}
?>

