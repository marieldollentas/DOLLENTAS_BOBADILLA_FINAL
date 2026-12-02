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
        $records[] = is_array($decoded) ? strip_secret_fields($decoded) : $decoded;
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
    if ($key === 'crmPipelineLeads') {
        $phone = isset($record['phone']) ? trim((string)$record['phone']) : '';
        $email = isset($record['email']) ? trim((string)$record['email']) : '';
        if ($phone === '' && $email === '') {
            respond(['success'=>false,'message'=>'Either email or phone is required.'], 422);
        }
    }
    $emailError = valid_email_fields($record);
    if ($emailError) respond(['success'=>false,'message'=>$emailError], 422);
    if ($key === 'crmCustomers') {
        $passwordError = valid_password_fields($record);
        if ($passwordError) respond(['success'=>false,'message'=>$passwordError], 422);
    }
    if ($key === 'crmCampaigns') {
        $campaignError = validate_campaign_record($record);
        if ($campaignError) respond(['success'=>false,'message'=>$campaignError], 422);
    }
    $pendingHash = null;
    if ($key === 'crmCustomers' && isset($record['password']) && is_string($record['password']) && $record['password'] !== '') {
        $pendingHash = password_hash($record['password'], PASSWORD_DEFAULT);
        if ($pendingHash === false) respond(['success'=>false,'message'=>'Could not hash the password.'], 500);
    }
    if ($action === 'create' && $id === '') $id = (string)($record['id'] ?? bin2hex(random_bytes(12)));
    if ($action === 'update' && $id === '') respond(['success'=>false,'message'=>'Record ID is required.'], 422);
    $record = strip_secret_fields($record);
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
    if ($pendingHash !== null) {
        $username = (string)($record['username'] ?? $record['keyFob'] ?? $id);
        $email = (string)($record['email'] ?? '');
        try {
            $userStmt = $conn->prepare("SELECT id, username, email FROM `crm_users` WHERE LOWER(username) = LOWER(?) LIMIT 1");
            $userStmt->bind_param('s', $username);
            $userStmt->execute();
            $existingUser = $userStmt->get_result()->fetch_assoc();
            $userStmt->close();

            // crm_users.email is unique, so check first instead of letting MySQL throw a 500 page.
            $emailOwner = null;
            if ($email !== '') {
                $emailStmt = $conn->prepare("SELECT id FROM `crm_users` WHERE LOWER(email) = LOWER(?) LIMIT 1");
                $emailStmt->bind_param('s', $email);
                $emailStmt->execute();
                $emailOwner = $emailStmt->get_result()->fetch_assoc();
                $emailStmt->close();
            }
            if ($emailOwner && (!$existingUser || (int)$emailOwner['id'] !== (int)$existingUser['id'])) {
                respond(['success'=>false,'message'=>'Email already registered.'], 409);
            }

            if ($existingUser) {
                $userId = (int)$existingUser['id'];
                $userStmt = $conn->prepare("UPDATE `crm_users` SET password_hash = ? WHERE id = ?");
                $userStmt->bind_param('si', $pendingHash, $userId);
            } else {
                $userStmt = $conn->prepare("INSERT INTO `crm_users` (username, email, password_hash, role) VALUES (?, ?, ?, 'member')");
                $userStmt->bind_param('sss', $username, $email, $pendingHash);
            }
            $userStmt->execute();
            $userStmt->close();
        } catch (Throwable $e) {
            respond(['success'=>false,'message'=>'Could not save the account password.'], 500);
        }
    }
    // An unchanged update is still a successful save, not a missing record.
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
