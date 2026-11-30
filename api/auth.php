<?php
require_once __DIR__ . '/_config.php';
global $conn;

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond(['success'=>false,'message'=>'This endpoint only accepts POST requests.'], 405);
}
$input = request_data();
if ((string)($input['action'] ?? '') !== 'login') {
    respond(['success'=>false,'message'=>'Unsupported authentication action.'], 400);
}

$username = trim((string)($input['username'] ?? ''));
$password = (string)($input['password'] ?? '');
if ($username === '' || $password === '') {
    respond(['success'=>false,'message'=>'Invalid username or password'], 401);
}

$stmt = $conn->prepare("SELECT username, email, password_hash, role FROM `crm_users` WHERE LOWER(username) = LOWER(?) LIMIT 1");
$stmt->bind_param('s', $username);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$user || $user['password_hash'] === '' || !password_verify($password, (string)$user['password_hash'])) {
    respond(['success'=>false,'message'=>'Invalid username or password'], 401);
}
if ($user['role'] !== 'member') {
    respond(['success'=>false,'message'=>'Invalid username or password'], 401);
}

$memberStmt = $conn->prepare(
    "SELECT data_json FROM `crm_member_accounts`
     WHERE LOWER(TRIM(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data_json, '$.username')), ''))) = LOWER(?)
        OR LOWER(TRIM(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data_json, '$.keyFob')), ''))) = LOWER(?)
     LIMIT 1"
);
$canonical = (string)$user['username'];
$memberStmt->bind_param('ss', $canonical, $canonical);
$memberStmt->execute();
$memberRow = $memberStmt->get_result()->fetch_assoc();
$memberStmt->close();
if (!$memberRow) {
    respond(['success'=>false,'message'=>'Invalid username or password'], 401);
}
$member = json_decode((string)$memberRow['data_json'], true);
if (!empty($member['archived'])) {
    respond(['success'=>false,'message'=>'This account belongs to a past member and is archived. Please contact the front desk to restore your membership.'], 403);
}

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
    session_start();
}
$_SESSION['crmUser'] = $canonical;
$_SESSION['crmRole'] = 'member';

respond(['success'=>true,'username'=>$canonical,'role'=>'member']);
