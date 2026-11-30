<?php
require_once __DIR__ . '/_config.php';
global $conn;
$input = request_data();
$action = (string)($input['action'] ?? '');
$key = (string)($input['key'] ?? '');
$id = trim((string)($input['id'] ?? ''));
$table = collection_table($key);
if (!$table) respond(['success'=>false,'message'=>'Unknown collection.'], 404);

if ($action === 'list') {
    $stmt = $conn->prepare("SELECT record_id, data_json FROM `$table` ORDER BY id DESC");
    $stmt->execute();
    $rows = $stmt->get_result();
    $records = [];
    while ($row = $rows->fetch_assoc()) {
        $decoded = json_decode($row['data_json'], true);
        $records[] = is_array($decoded) ? strip_recovery_fields($decoded) : $decoded;
    }
    respond(['success'=>true,'data'=>$records]);
}
if ($action === 'create' || $action === 'update') {
    $record = $input['record'] ?? null;
    if (!is_array($record)) respond(['success'=>false,'message'=>'A record is required.'], 422);
    $requiredByCollection = [
        'crmCustomers' => ['name', 'email'],
        'crmDirectory' => ['name'],
        'crmPipelineLeads' => ['name'],
        'crmCoaches' => ['name', 'email'],
        'crmStaffDirectory' => ['name']
    ];
    foreach ($requiredByCollection[$key] ?? [] as $field) {
        if (!isset($record[$field]) || trim((string)$record[$field]) === '') {
            respond(['success'=>false,'message'=>ucfirst(str_replace('_', ' ', $field)).' is required.'], 422);
        }
    }
    $emailError = valid_email_fields($record);
    if ($emailError) respond(['success'=>false,'message'=>$emailError], 422);
    if ($key === 'crmCustomers') {
        $passwordError = valid_password_fields($record);
        if ($passwordError) respond(['success'=>false,'message'=>$passwordError], 422);
    }
    if ($action === 'create' && $id === '') $id = (string)($record['id'] ?? bin2hex(random_bytes(12)));
    if ($action === 'update' && $id === '') respond(['success'=>false,'message'=>'Record ID is required.'], 422);
    $record = strip_recovery_fields($record);
    $record['id'] = $id;
    $json = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($action === 'create') {
        $stmt = $conn->prepare("INSERT INTO `$table` (record_id, data_json) VALUES (?, ?)");
    } else {
        $stmt = $conn->prepare("UPDATE `$table` SET data_json=? WHERE record_id=?");
    }
    if ($action === 'create') $stmt->bind_param('ss', $id, $json);
    else $stmt->bind_param('ss', $json, $id);
    $stmt->execute();
    if ($action === 'update' && $stmt->affected_rows === 0) respond(['success'=>false,'message'=>'Record not found or unchanged.'], 404);
    respond(['success'=>true,'id'=>$id,'record'=>$record]);
}
if ($action === 'delete') {
    if ($id === '') respond(['success'=>false,'message'=>'Record ID is required.'], 422);
    $stmt = $conn->prepare("DELETE FROM `$table` WHERE record_id=?");
    $stmt->bind_param('s', $id);
    $stmt->execute();
    if ($stmt->affected_rows === 0) respond(['success'=>false,'message'=>'Record not found.'], 404);
    respond(['success'=>true,'message'=>'Record deleted.']);
}
respond(['success'=>false,'message'=>'Unsupported action.'], 400);
