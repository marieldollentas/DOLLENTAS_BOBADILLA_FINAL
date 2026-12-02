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
// Campaign posts are hosted by one network. Mapping the host back to a
// platform lets both the PHP API and the browser reject a link that was pasted
// under the wrong platform, including the x.com / "X" spelling of Twitter.
function campaign_post_url_platform(string $host): string {
    $host = strtolower($host);
    $hosts = [
        'Instagram' => ['instagram.com', 'www.instagram.com', 'm.instagram.com'],
        'Facebook' => ['facebook.com', 'www.facebook.com', 'm.facebook.com', 'web.facebook.com', 'mbasic.facebook.com', 'fb.watch', 'fb.com'],
        'Twitter' => ['twitter.com', 'www.twitter.com', 'x.com', 'www.x.com'],
        'TikTok' => ['tiktok.com', 'www.tiktok.com', 'vm.tiktok.com'],
        'LinkedIn' => ['linkedin.com', 'www.linkedin.com']
    ];
    foreach ($hosts as $platform => $names) {
        if (in_array($host, $names, true)) return $platform;
    }
    return 'Other';
}
function campaign_platform_matches(string $detected, string $platform): bool {
    if ($detected === '') return false;
    if (in_array($platform, ['Instagram', 'Facebook', 'Twitter', 'TikTok', 'Other'], true)) {
        return $platform === $detected;
    }
    // "Other" is stored as the custom name itself. Known networks may be named
    // by their usual aliases; unknown hosts accept any custom label.
    $aliases = [
        'Instagram' => ['instagram', 'instagram.com'],
        'Facebook' => ['facebook', 'fb', 'facebook.com'],
        'Twitter' => ['twitter', 'x', 'twitter/x', 'twitter x'],
        'TikTok' => ['tiktok', 'tiktok.com'],
        'LinkedIn' => ['linkedin', 'linkedin.com']
    ];
    return $detected === 'Other' || in_array(strtolower($platform), $aliases[$detected] ?? [], true);
}
function validate_campaign_record(array &$record): ?string {
    $linkField = '';
    $raw = '';
    foreach (['postUrl', 'url'] as $field) {
        if (isset($record[$field]) && is_string($record[$field]) && trim($record[$field]) !== '') {
            $linkField = $field;
            $raw = trim($record[$field]);
            break;
        }
    }
    if ($linkField === '') return null; // Legacy records without a link are left alone.

    // Links pasted without a scheme are normalised before being stored.
    $candidate = preg_match('~^https?://~i', $raw) ? $raw : 'https://' . $raw;
    if (filter_var($candidate, FILTER_VALIDATE_URL) === false) {
        return 'Please enter a valid post link.';
    }
    $parts = parse_url($candidate);
    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    $host = strtolower((string)($parts['host'] ?? ''));
    if (($scheme !== 'http' && $scheme !== 'https') || $host === '' || strpos($host, '.') === false) {
        return 'Please enter a valid post link with a domain (e.g. instagram.com/p/XXXXXX).';
    }

    $platform = isset($record['platform']) ? trim((string)$record['platform']) : '';
    $detected = campaign_post_url_platform($host);
    if ($platform === '' || !campaign_platform_matches($detected, $platform)) {
        $label = $detected === 'Twitter' ? 'X / Twitter' : $detected;
        $chosen = $platform === '' ? 'no platform' : $platform;
        return "This link is for $label, but $chosen is selected. Choose a matching platform or paste a different link.";
    }

    $record[$linkField] = $candidate;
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
