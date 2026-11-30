<?php
require_once __DIR__ . '/_config.php';
global $conn;

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    respond(['success'=>false,'message'=>'This endpoint only accepts POST requests.'], 405);
}

$input = request_data();

function reg_string(array $input, string $key): string {
    $value = $input[$key] ?? '';
    return is_scalar($value) ? (string)$value : '';
}

function reg_phone_digits($value): string {
    $digits = preg_replace('/\D/', '', is_scalar($value) ? (string)$value : '') ?: '';
    if (strlen($digits) > 10 && strpos($digits, '63') === 0) $digits = substr($digits, 2);
    if (strpos($digits, '0') === 0) $digits = substr($digits, 1);
    return substr($digits, 0, 10);
}

function reg_valid_name(string $name): bool {
    return preg_match('/^[A-Za-zñÑ\s]+$/u', $name) === 1;
}

function reg_birthday_error(string $birthday): ?string {
    $date = DateTime::createFromFormat('!Y-m-d', $birthday);
    $errors = DateTime::getLastErrors();
    if (!$date || (is_array($errors) && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
        return 'Please enter a valid birthday.';
    }
    $today = new DateTime('today');
    if ($date > $today) return 'Your birthday cannot be in the future.';
    $earliest = (clone $today)->modify('-100 years');
    if ($date < $earliest) return 'Your birthday cannot be more than 100 years ago.';
    if ($date->diff($today)->y < 18) return 'You must be at least 18 years old to register.';
    return null;
}

$firstName = trim(reg_string($input, 'firstName'));
$middleName = trim(reg_string($input, 'middleName'));
$lastName = trim(reg_string($input, 'lastName'));
$suffix = trim(reg_string($input, 'suffix'));
$gender = trim(reg_string($input, 'gender'));
$genderIdentity = trim(reg_string($input, 'genderIdentity'));
$birthday = trim(reg_string($input, 'birthday'));
$email = trim(reg_string($input, 'email'));
$phone = reg_phone_digits(reg_string($input, 'phone'));
$address = trim(reg_string($input, 'address'));
$tier = trim(reg_string($input, 'tier'));
$exp = trim(reg_string($input, 'exp'));
$keyFob = trim(reg_string($input, 'keyFob'));
$password = reg_string($input, 'password');
$pin = reg_string($input, 'pin');
$pinConfirm = reg_string($input, 'pinConfirm');
$agreeTerms = $input['agreeTerms'] ?? false;

if ($firstName === '' || $lastName === '') respond(['success'=>false,'message'=>'Please enter your first and last name.'], 422);
if (!reg_valid_name($firstName) || !reg_valid_name($lastName)) {
    respond(['success'=>false,'message'=>'Names may only contain letters and spaces, except ñ or Ñ.'], 422);
}
if ($middleName !== '' && !reg_valid_name($middleName)) {
    respond(['success'=>false,'message'=>'Middle name may only contain letters and spaces, except ñ or Ñ.'], 422);
}
if ($birthday === '') respond(['success'=>false,'message'=>'Please enter your birthday.'], 422);
$birthdayError = reg_birthday_error($birthday);
if ($birthdayError) respond(['success'=>false,'message'=>$birthdayError], 422);
if ($gender === '') respond(['success'=>false,'message'=>'Please select your gender.'], 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) respond(['success'=>false,'message'=>'Please enter a valid email address.'], 422);
if ($phone !== '' && strlen($phone) !== 10) respond(['success'=>false,'message'=>'Enter the 10-digit mobile number after +63.'], 422);
if (!preg_match('/^[0-9]{8}$/', $keyFob)) respond(['success'=>false,'message'=>'A valid Key Fob Number is required.'], 422);
if ($password === '') respond(['success'=>false,'message'=>'Password is required.'], 422);
$passwordError = valid_password_fields(['password' => $password]);
if ($passwordError) respond(['success'=>false,'message'=>$passwordError], 422);
if (!preg_match('/^[0-9]{6}$/', $pin)) respond(['success'=>false,'message'=>'Recovery PIN must be exactly 6 numeric digits.'], 422);
if ($pin !== $pinConfirm) respond(['success'=>false,'message'=>'Recovery PINs do not match.'], 422);
if (!is_scalar($agreeTerms) || !preg_match('/^(1|true|on|yes)$/i', (string)$agreeTerms)) {
    respond(['success'=>false,'message'=>'Please agree to the Terms and Conditions before registering.'], 422);
}

$duplicate = $conn->prepare(
    "SELECT record_id FROM `crm_member_accounts`
     WHERE LOWER(TRIM(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data_json, '$.username')), ''))) = ?
        OR LOWER(TRIM(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data_json, '$.keyFob')), ''))) = ?
        OR LOWER(TRIM(COALESCE(JSON_UNQUOTE(JSON_EXTRACT(data_json, '$.email')), ''))) = ?
     LIMIT 1"
);
$duplicateEmail = strtolower($email);
$duplicate->bind_param('sss', $keyFob, $keyFob, $duplicateEmail);
$duplicate->execute();
$duplicateRow = $duplicate->get_result()->fetch_assoc();
$duplicate->close();
if ($duplicateRow) respond(['success'=>false,'message'=>'That Key Fob Number or email is already registered.'], 409);

$userCheck = $conn->prepare("SELECT id FROM `crm_users` WHERE LOWER(username) = LOWER(?) OR LOWER(email) = LOWER(?) LIMIT 1");
$userCheck->bind_param('ss', $keyFob, $duplicateEmail);
$userCheck->execute();
$existingUser = $userCheck->get_result()->fetch_assoc();
$userCheck->close();
if ($existingUser) respond(['success'=>false,'message'=>'That Key Fob Number or email is already registered.'], 409);

$fullName = $firstName . ($middleName !== '' ? ' ' . $middleName : '') . ' ' . $lastName . ($suffix !== '' ? ' ' . $suffix : '');
$recordId = 'reg-' . bin2hex(random_bytes(12));
$record = [
    'id' => $recordId,
    'username' => $keyFob,
    'keyFob' => $keyFob,
    'name' => $fullName,
    'firstName' => $firstName,
    'middleName' => $middleName,
    'lastName' => $lastName,
    'suffix' => $suffix,
    'gender' => $gender,
    'genderIdentity' => $genderIdentity,
    'birthday' => $birthday,
    'email' => $email,
    'phone' => $phone !== '' ? '0' . $phone : '',
    'address' => $address,
    'tier' => $tier,
    'joined' => date('Y-m-d'),
    'exp' => preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $exp) ? $exp : ''
];

$conn->begin_transaction();
try {
    $json = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) throw new RuntimeException('Could not encode the member record.');

    $memberStmt = $conn->prepare("INSERT INTO `crm_member_accounts` (record_id, data_json) VALUES (?, ?)");
    $memberStmt->bind_param('ss', $recordId, $json);
    $memberStmt->execute();
    $memberStmt->close();

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    if ($passwordHash === false) throw new RuntimeException('Could not hash the password.');
    $userStmt = $conn->prepare("INSERT INTO `crm_users` (username, email, password_hash, role) VALUES (?, ?, ?, 'member')");
    $userStmt->bind_param('sss', $keyFob, $email, $passwordHash);
    $userStmt->execute();
    $userStmt->close();

    $pinHash = password_hash($pin, PASSWORD_DEFAULT);
    if ($pinHash === false) throw new RuntimeException('Could not hash the Recovery PIN.');
    $expires = RECOVERY_PIN_EXPIRES_AT;
    $pinStmt = $conn->prepare(
        "INSERT INTO `crm_recovery_pins` (member_ref, record_id, pin_hash, failed_attempts, locked_until, expires_at)
         VALUES (?, ?, ?, 0, NULL, ?)"
    );
    $pinStmt->bind_param('ssss', $keyFob, $recordId, $pinHash, $expires);
    $pinStmt->execute();
    $pinStmt->close();

    $conn->commit();
} catch (Throwable $e) {
    $conn->rollback();
    respond(['success'=>false,'message'=>'Registration could not be saved. Make sure the Recovery PIN migration has been imported, then try again.'], 500);
}

respond(['success'=>true,'keyFob'=>$keyFob,'recordId'=>$recordId]);
