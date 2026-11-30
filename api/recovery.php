<?php
require_once __DIR__ . '/_config.php';
global $conn;

if (session_status() === PHP_SESSION_NONE) {
    $secureCookie = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','httponly'=>true,'samesite'=>'Lax','secure'=>$secureCookie]);
    session_start();
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond(['success'=>false,'message'=>'This endpoint only accepts POST requests.'], 405);
}

$input = request_data();
$action = (string)($input['action'] ?? '');

if ($action === 'cancel_recovery') {
    unset($_SESSION['recovery_auth']);
    respond(['success'=>true]);
}

function recovery_member(\mysqli $conn, string $identifier): ?array {
    $needle = strtolower(trim($identifier));
    if ($needle === '') return null;
    $stmt = $conn->prepare(
        "SELECT record_id, data_json FROM `crm_member_accounts`
         WHERE LOWER(TRIM(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data_json, '$.keyFob')), ''))) = ?
            OR LOWER(TRIM(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data_json, '$.username')), ''))) = ?
            OR LOWER(TRIM(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data_json, '$.email')), ''))) = ?
         LIMIT 1"
    );
    $stmt->bind_param('sss', $needle, $needle, $needle);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$row) return null;
    $record = json_decode((string)$row['data_json'], true);
    if (!is_array($record) || !empty($record['archived'])) return null;
    $record['record_id'] = (string)$row['record_id'];
    return $record;
}

function recovery_pin_valid($pin): bool {
    return is_string($pin) && preg_match('/^[0-9]{6}$/', $pin) === 1;
}

function recovery_phone_digits($value): string {
    $digits = preg_replace('/\D/', '', (string)$value) ?: '';
    if (strlen($digits) > 10 && strpos($digits, '63') === 0) $digits = substr($digits, 2);
    if (strpos($digits, '0') === 0) $digits = substr($digits, 1);
    return substr($digits, 0, 10);
}

function recovery_mask_email($value): string {
    $email = trim((string)$value);
    if ($email === '') return '—';
    $parts = explode('@', $email, 2);
    if (count($parts) !== 2 || $parts[0] === '') return '—';
    return substr($parts[0], 0, 1) . str_repeat('*', max(1, strlen($parts[0]) - 1)) . '@' . $parts[1];
}

function recovery_string(array $input, string $key): string {
    $value = $input[$key] ?? '';
    return is_scalar($value) ? (string)$value : '';
}

if ($action === 'identify') {
    $member = recovery_member($conn, recovery_string($input, 'identifier'));
    if (!$member) respond(['success'=>false,'message'=>'No active member account was found for that Key Fob Number or email.'], 404);
    $keyFob = (string)($member['keyFob'] ?? $member['username'] ?? '');
    respond(['success'=>true,'member'=>['keyFob'=>$keyFob,'emailMasked'=>recovery_mask_email($member['email'] ?? '')]]);
}

if ($action === 'set_pin') {
    $pin = recovery_string($input, 'pin');
    if (!recovery_pin_valid($pin)) respond(['success'=>false,'message'=>'Recovery PIN must be exactly 6 numeric digits.'], 422);

    $member = recovery_member($conn, recovery_string($input, 'identifier'));
    if (!$member) respond(['success'=>false,'message'=>'No active member account was found for that Key Fob Number or email.'], 404);

    $birthday = trim(recovery_string($input, 'birthday'));
    $phone = recovery_phone_digits(recovery_string($input, 'phone'));
    $savedBirthday = trim((string)($member['birthday'] ?? ''));
    $savedPhone = recovery_phone_digits($member['phone'] ?? '');
    $verified = ($birthday !== '' && $birthday === $savedBirthday) ||
                ($phone !== '' && $savedPhone !== '' && $phone === $savedPhone);
    if (!$verified) respond(['success'=>false,'message'=>'The verification details do not match this member account.'], 403);

    $conn->begin_transaction();
    try {
        $hash = password_hash($pin, PASSWORD_DEFAULT);
        if ($hash === false) throw new RuntimeException('Could not hash the Recovery PIN.');
        $recordId = (string)$member['record_id'];
        $memberRef = (string)($member['keyFob'] ?? $member['username'] ?? $recordId);
        $stmt = $conn->prepare(
            "INSERT INTO `crm_recovery_pins` (member_ref, record_id, pin_hash, failed_attempts, locked_until, expires_at)
             VALUES (?, ?, ?, 0, NULL, DATE_ADD(NOW(), INTERVAL 24 HOUR))
             ON DUPLICATE KEY UPDATE record_id=VALUES(record_id), pin_hash=VALUES(pin_hash),
                expires_at=DATE_ADD(NOW(), INTERVAL 24 HOUR), updated_at=NOW()"
        );
        $stmt->bind_param('sss', $memberRef, $recordId, $hash);
        $stmt->execute();
        $stmt->close();

        $stale = $conn->prepare("DELETE FROM `crm_password_resets` WHERE member_ref = ? OR expires_at <= NOW()");
        $stale->bind_param('s', $memberRef);
        $stale->execute();
        $stale->close();

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        respond(['success'=>false,'message'=>'Could not save the Recovery PIN. Please try again.'], 500);
    }
    respond(['success'=>true,'message'=>'Recovery PIN saved. It expires in 24 hours.','expiresInSeconds'=>86400]);
}

if ($action === 'verify_pin') {
    unset($_SESSION['recovery_auth']);
    $pin = recovery_string($input, 'pin');
    if (!recovery_pin_valid($pin)) respond(['success'=>false,'message'=>'Invalid recovery PIN.'], 401);

    $member = recovery_member($conn, recovery_string($input, 'identifier'));
    if (!$member) respond(['success'=>false,'message'=>'Invalid recovery PIN or identifier.'], 401);

    $conn->begin_transaction();
    try {
        $memberRef = (string)($member['keyFob'] ?? $member['username'] ?? $member['record_id']);
        $stmt = $conn->prepare(
            "SELECT id, pin_hash, failed_attempts,
                    (locked_until IS NOT NULL AND locked_until > NOW()) AS is_locked,
                    TIMESTAMPDIFF(SECOND, NOW(), locked_until) AS lock_seconds,
                    (expires_at <= NOW()) AS is_expired
             FROM `crm_recovery_pins` WHERE member_ref = ? FOR UPDATE"
        );
        $stmt->bind_param('s', $memberRef);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            $conn->rollback();
            respond(['success'=>false,'message'=>'This account does not have a Recovery PIN registered. Recovery by PIN is unavailable; please contact the front desk for help.'], 404);
        }
        if ((int)$row['is_locked'] === 1) {
            $conn->rollback();
            $minutes = max(1, (int)ceil((int)$row['lock_seconds'] / 60));
            respond(['success'=>false,'message'=>'Too many incorrect attempts. Please try again in ' . $minutes . ' minutes.'], 429);
        }
        if ((int)$row['is_expired'] === 1) {
            $conn->rollback();
            respond(['success'=>false,'message'=>'This Recovery PIN has expired. Please register a new one.'], 410);
        }

        if (!password_verify($pin, (string)$row['pin_hash'])) {
            $attempts = (int)$row['failed_attempts'] + 1;
            $pinId = (int)$row['id'];
            if ($attempts >= 5) {
                $update = $conn->prepare("UPDATE `crm_recovery_pins` SET failed_attempts=?, locked_until=DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id=?");
            } else {
                $update = $conn->prepare("UPDATE `crm_recovery_pins` SET failed_attempts=?, locked_until=locked_until WHERE id=?");
            }
            $update->bind_param('ii', $attempts, $pinId);
            $update->execute();
            $update->close();
            $conn->commit();
            respond(['success'=>false,'message'=>'Invalid recovery PIN.'], 401);
        }

        $pinId = (int)$row['id'];
        $reset = $conn->prepare("UPDATE `crm_recovery_pins` SET failed_attempts=0, locked_until=NULL WHERE id=?");
        $reset->bind_param('i', $pinId);
        $reset->execute();
        $reset->close();

        $stale = $conn->prepare("DELETE FROM `crm_password_resets` WHERE member_ref = ? OR expires_at <= NOW()");
        $stale->bind_param('s', $memberRef);
        $stale->execute();
        $stale->close();

        $authId = bin2hex(random_bytes(32));
        $authHash = hash('sha256', $authId);
        $_SESSION['recovery_auth'] = [
            'id' => $authId,
            'member_ref' => $memberRef,
            'expires_at' => time() + 900
        ];
        $insert = $conn->prepare(
            "INSERT INTO `crm_password_resets` (member_ref, token_hash, expires_at)
             VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))"
        );
        $insert->bind_param('ss', $memberRef, $authHash);
        $insert->execute();
        $insert->close();

        $conn->commit();
    } catch (Throwable $e) {
        unset($_SESSION['recovery_auth']);
        $conn->rollback();
        respond(['success'=>false,'message'=>'Could not verify the Recovery PIN. Please try again.'], 500);
    }
    respond(['success'=>true,'keyFob'=>$memberRef,'name'=>(string)($member['name'] ?? 'Valued Member'),'expiresInSeconds'=>900]);
}

if ($action === 'reset_password') {
    $newPassword = recovery_string($input, 'newPassword');
    $confirmPassword = recovery_string($input, 'confirmPassword');
    if ($confirmPassword === '') $confirmPassword = recovery_string($input, 'confirm');
    if ($newPassword === '') respond(['success'=>false,'message'=>'Password is required.'], 422);
    $passwordError = valid_password_fields(['password' => $newPassword]);
    if ($passwordError) respond(['success'=>false,'message'=>$passwordError], 422);
    if ($newPassword !== $confirmPassword) respond(['success'=>false,'message'=>'Passwords do not match.'], 422);

    $auth = $_SESSION['recovery_auth'] ?? null;
    if (!is_array($auth) || empty($auth['id']) || empty($auth['member_ref']) || (int)($auth['expires_at'] ?? 0) < time()) {
        unset($_SESSION['recovery_auth']);
        respond(['success'=>false,'message'=>'Recovery authorization is missing or has expired. Please verify your Recovery PIN again.'], 401);
    }
    $authMemberRef = (string)$auth['member_ref'];

    $conn->begin_transaction();
    try {
        $authHash = hash('sha256', (string)$auth['id']);
        $stmt = $conn->prepare(
            "SELECT id, member_ref FROM `crm_password_resets`
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > NOW() FOR UPDATE"
        );
        $stmt->bind_param('s', $authHash);
        $stmt->execute();
        $tokenRow = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$tokenRow || (string)$tokenRow['member_ref'] !== $authMemberRef) {
            $conn->rollback();
            unset($_SESSION['recovery_auth']);
            respond(['success'=>false,'message'=>'Recovery authorization is missing or has expired. Please verify your Recovery PIN again.'], 401);
        }

        $memberRef = $authMemberRef;
        $member = recovery_member($conn, $memberRef);
        if (!$member) {
            $conn->rollback();
            respond(['success'=>false,'message'=>'Member account could not be found.'], 404);
        }
        $recordId = (string)$member['record_id'];
        $memberStmt = $conn->prepare("SELECT data_json FROM `crm_member_accounts` WHERE record_id = ? FOR UPDATE");
        $memberStmt->bind_param('s', $recordId);
        $memberStmt->execute();
        $memberRow = $memberStmt->get_result()->fetch_assoc();
        $memberStmt->close();
        if (!$memberRow) {
            $conn->rollback();
            respond(['success'=>false,'message'=>'Member account could not be found.'], 404);
        }

        $record = json_decode((string)$memberRow['data_json'], true);
        if (!is_array($record)) {
            $conn->rollback();
            respond(['success'=>false,'message'=>'Member account could not be read.'], 500);
        }
        unset($record['password']);
        $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
        if ($passwordHash === false) {
            $conn->rollback();
            respond(['success'=>false,'message'=>'Could not hash the new password.'], 500);
        }
        $json = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            $conn->rollback();
            respond(['success'=>false,'message'=>'Could not encode the updated member record.'], 500);
        }

        $updateMember = $conn->prepare("UPDATE `crm_member_accounts` SET data_json = ? WHERE record_id = ?");
        $updateMember->bind_param('ss', $json, $recordId);
        $updateMember->execute();
        $updateMember->close();

        $username = (string)($record['username'] ?? $record['keyFob'] ?? $memberRef);
        $email = (string)($record['email'] ?? '');
        $userStmt = $conn->prepare("SELECT id FROM `crm_users` WHERE LOWER(username) = LOWER(?) LIMIT 1");
        $userStmt->bind_param('s', $username);
        $userStmt->execute();
        $existingUser = $userStmt->get_result()->fetch_assoc();
        $userStmt->close();
        if ($existingUser) {
            $userId = (int)$existingUser['id'];
            $userStmt = $conn->prepare("UPDATE `crm_users` SET password_hash = ? WHERE id = ?");
            $userStmt->bind_param('si', $passwordHash, $userId);
        } else {
            $userStmt = $conn->prepare("INSERT INTO `crm_users` (username, email, password_hash, role) VALUES (?, ?, ?, 'member')");
            $userStmt->bind_param('sss', $username, $email, $passwordHash);
        }
        $userStmt->execute();
        $userStmt->close();

        $authRowId = (int)$tokenRow['id'];
        $useToken = $conn->prepare("UPDATE `crm_password_resets` SET used_at = NOW() WHERE id = ?");
        $useToken->bind_param('i', $authRowId);
        $useToken->execute();
        $useToken->close();

        $conn->commit();
        unset($_SESSION['recovery_auth']);
        session_regenerate_id(true);
    } catch (Throwable $e) {
        $conn->rollback();
        respond(['success'=>false,'message'=>'Could not reset the password. Please try again.'], 500);
    }
    respond(['success'=>true,'message'=>'Password has been reset. You can now sign in with your Key Fob Number and new password.']);
}

respond(['success'=>false,'message'=>'Unsupported recovery action.'], 400);
