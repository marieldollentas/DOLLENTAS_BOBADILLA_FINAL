<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    echo "Run this migration from the command line only.\n";
    exit;
}
require_once __DIR__ . '/db.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn->set_charset('utf8mb4');

$rows = $conn->query("SELECT record_id, data_json FROM `crm_member_accounts` ORDER BY id")->fetch_all(MYSQLI_ASSOC);
$migrated = 0;
$stripped = 0;
$skipped = 0;

foreach ($rows as $row) {
    $record = json_decode((string)$row['data_json'], true);
    if (!is_array($record)) { $skipped++; continue; }
    $plain = $record['password'] ?? null;
    if (!is_string($plain) || $plain === '') { $skipped++; continue; }

    $username = (string)($record['username'] ?? $record['keyFob'] ?? '');
    $email = (string)($record['email'] ?? '');
    if ($username === '') { $skipped++; continue; }

    $userStmt = $conn->prepare("SELECT id, password_hash FROM `crm_users` WHERE LOWER(username) = LOWER(?) LIMIT 1");
    $userStmt->bind_param('s', $username);
    $userStmt->execute();
    $user = $userStmt->get_result()->fetch_assoc();
    $userStmt->close();

    $conn->begin_transaction();
    try {
        if ($user && !empty($user['password_hash'])) {
            $alreadyHashed = true;
        } else {
            $alreadyHashed = false;
            $hash = password_hash($plain, PASSWORD_DEFAULT);
            if ($hash === false) throw new RuntimeException('Could not hash password.');
            if ($user) {
                $userId = (int)$user['id'];
                $userStmt = $conn->prepare("UPDATE `crm_users` SET password_hash = ? WHERE id = ?");
                $userStmt->bind_param('si', $hash, $userId);
            } else {
                $userStmt = $conn->prepare("INSERT INTO `crm_users` (username, email, password_hash, role) VALUES (?, ?, ?, 'member')");
                $userStmt->bind_param('sss', $username, $email, $hash);
            }
            $userStmt->execute();
            $userStmt->close();
        }

        unset($record['password']);
        $json = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) throw new RuntimeException('Could not encode member record.');
        $recordId = (string)$row['record_id'];
        $update = $conn->prepare("UPDATE `crm_member_accounts` SET data_json = ? WHERE record_id = ?");
        $update->bind_param('ss', $json, $recordId);
        $update->execute();
        $update->close();
        $conn->commit();
        if ($alreadyHashed) $stripped++; else $migrated++;
    } catch (Throwable $e) {
        $conn->rollback();
        echo "FAILED for $username: " . $e->getMessage() . "\n";
    }
}

echo "migrated=$migrated stripped_existing_hash=$stripped skipped=$skipped\n";
