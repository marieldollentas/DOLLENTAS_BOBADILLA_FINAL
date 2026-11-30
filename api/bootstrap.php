<?php
require_once __DIR__ . '/_config.php';
global $conn;
$result = [];
foreach (COLLECTION_TABLES as $key => $table) {
    $rows = $conn->query("SELECT record_id, data_json FROM `$table`");
    $items = [];
    while ($row = $rows->fetch_assoc()) {
        $decoded = json_decode($row['data_json'], true);
        if (is_array($decoded)) {
            $decoded = strip_secret_fields($decoded);
            if (!isset($decoded['id']) || $decoded['id'] === '') {
                $decoded['id'] = $row['record_id'];
            }
        }
        if ($decoded !== null) $items[$row['record_id']] = $decoded;
    }
    $result[$key] = array_values($items);
}
$settings = $conn->query('SELECT setting_key, setting_value FROM crm_settings');
while ($row = $settings->fetch_assoc()) $result[$row['setting_key']] = $row['setting_value'];
respond(['success' => true, 'data' => $result]);
