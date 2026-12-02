<?php
require_once __DIR__ . '/_config.php';
global $conn;
$data = request_data();
$key = trim((string)($data['key'] ?? ''));
$value = $data['value'] ?? null;
if ($key === '' || $value === null) respond(['success'=>false,'message'=>'Missing collection key or value.'], 422);

$table = collection_table($key);
if ($table !== null) {
    if (!is_array($value) || !array_is_list($value)) respond(['success'=>false,'message'=>'Collection data must be a list.'], 422);
    if (count($value) > 10000) respond(['success'=>false,'message'=>'Too many records.'], 413);
    $conn->begin_transaction();
    try {
        $upsert = $conn->prepare("INSERT INTO `$table` (record_id, data_json) VALUES (?, ?) ON DUPLICATE KEY UPDATE data_json = VALUES(data_json)");
        foreach ($value as $index => $record) {
            if (!is_array($record)) continue;
            $emailError = valid_email_fields($record);
            if ($emailError) throw new InvalidArgumentException($emailError);
            if ($key === 'crmCustomers') {
                $passwordError = valid_password_fields($record);
                if ($passwordError) throw new InvalidArgumentException($passwordError);
            }
            if ($key === 'crmCampaigns') {
                $campaignError = validate_campaign_record($record);
                if ($campaignError) throw new InvalidArgumentException($campaignError);
            }
            $recordId = isset($record['id']) ? (string)$record['id'] : (string)$index;
            if ($recordId === '') $recordId = (string)$index;
            $record = strip_secret_fields($record);
            $json = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json === false) throw new RuntimeException('Could not encode a record.');
            $upsert->bind_param('ss', $recordId, $json);
            $upsert->execute();
        }
        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        $status = $e instanceof InvalidArgumentException ? 422 : 500;
        respond(['success'=>false,'message'=>$status === 422 ? $e->getMessage() : 'Could not save records.'], $status);
    }
} else {
    if (strlen($key) > 191 || is_array($value) || is_object($value)) respond(['success'=>false,'message'=>'Invalid setting.'], 422);
    $value = (string)$value;
    $stmt = $conn->prepare('INSERT INTO crm_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
    $stmt->bind_param('ss', $key, $value);
    $stmt->execute();
}
respond(['success'=>true,'message'=>'Saved.']);
