<?php
session_start();
require __DIR__ . '/inc/connect.php';
require __DIR__ . '/vendor/autoload.php';

use Jacq\Services\Permission;
use Jacq\Services\SnapshotHistory;

$historyId = isset($_GET['sel']) ? intval($_GET['sel']) : 0;
if ($historyId <= 0) {
    http_response_code(400);
    exit('A valid ID is required.');
}
$history = null;
try {
    $history = SnapshotHistory::load('collector', $historyId);
} catch (Throwable $e) {
    error_log('Unable to load collector history: ' . $e->getMessage());
}
$historyTitle = 'Collector history';
$showNames = Permission::has('specimensHistory');
require __DIR__ . '/templates/snapshot_history.php';
