<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/db.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

const COLLECTION_TABLES = [
    'crmCustomers' => 'crm_member_accounts',
    'crmDirectory' => 'crm_members',
    'crmMemberProgress' => 'crm_member_progress',
    'crmPipelineLeads' => 'crm_leads',
    'crmStaffTickets' => 'crm_staff_tickets',
    'crmInquiries' => 'crm_inquiries',
    'crmCoaches' => 'crm_coaches',
    'crmCoachAssignments' => 'crm_coach_assignments',
    'crmCoachSessions' => 'crm_coach_sessions',
    'crmStaffDirectory' => 'crm_staff',
    'crmCampaigns' => 'crm_campaigns',
    'crmActivities' => 'crm_activities'
];

const RECOVERY_PIN_EXPIRES_AT = '2099-12-31 23:59:59';

function respond(array $body, int $status = 200): never {
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function request_data(): array {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);
    return is_array($data) ? $data : [];
}
function valid_email_fields(mixed $value, string $path = ''): ?string {
    if (!is_array($value)) return null;
    foreach ($value as $key => $item) {
        if (is_array($item)) {
            $error = valid_email_fields($item, $path . '.' . $key);
            if ($error) return $error;
        } elseif (strtolower((string)$key) === 'email' && $item !== '' && $item !== null &&
                  !in_array(trim((string)$item), ['—', '-', 'N/A'], true) &&
                  !filter_var((string)$item, FILTER_VALIDATE_EMAIL)) {
            return 'Please provide a valid email address.';
        }
    }
    return null;
}
function valid_password_fields(mixed $value, string $path = ''): ?string {
    if (!is_array($value)) return null;
    foreach ($value as $key => $item) {
        if (is_array($item)) {
            $error = valid_password_fields($item, $path . '.' . $key);
            if ($error) return $error;
        } elseif (strtolower((string)$key) === 'password' && is_string($item) && $item !== '') {
            if (strlen($item) < 8) return 'Password must be at least 8 characters long.';
            if (strlen($item) > 128) return 'Password cannot exceed 128 characters.';
            if (!preg_match('/[A-Z]/', $item)) return 'Password must include at least one uppercase letter (A-Z).';
            if (!preg_match('/[a-z]/', $item)) return 'Password must include at least one lowercase letter (a-z).';
            if (!preg_match('/[0-9]/', $item)) return 'Password must include at least one number (0-9).';
            if (!preg_match('/[^A-Za-z0-9]/', $item)) return 'Password must include at least one special character (e.g., @, #, $, !).';
        }
    }
    return null;
}
function strip_recovery_fields(array $record): array {
    $blocked = ['pin','pinhash','recoverypin','token','tokenhash','resettoken','recoverytoken'];
    foreach (array_keys($record) as $key) {
        if (in_array(strtolower(preg_replace('/[^a-z0-9]/i', '', (string)$key)), $blocked, true)) {
            unset($record[$key]);
        }
    }
    return $record;
}
function strip_secret_fields(array $record): array {
    $record = strip_recovery_fields($record);
    foreach (array_keys($record) as $key) {
        if (strtolower((string)$key) === 'password') unset($record[$key]);
    }
    return $record;
}
function collection_table(string $key): ?string {
    return COLLECTION_TABLES[$key] ?? null;
}
