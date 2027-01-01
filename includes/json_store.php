<?php
/**
 * File-based storage when pdo_mysql / pdo_sqlite are unavailable (Windows PHP).
 */

declare(strict_types=1);

/**
 * @return array{submissions:list<array<string,mixed>>,admins:list<array<string,mixed>>,security_events:list<array<string,mixed>>,next_submission_id:int,next_event_id:int}
 */
function readJsonStore(): array
{
    if (!is_file(JSON_STORE_PATH)) {
        return [
            'submissions' => [],
            'admins' => [],
            'security_events' => [],
            'next_submission_id' => 1,
            'next_event_id' => 1,
        ];
    }
    $data = json_decode((string) file_get_contents(JSON_STORE_PATH), true);
    if (!is_array($data)) {
        return [
            'submissions' => [],
            'admins' => [],
            'security_events' => [],
            'next_submission_id' => 1,
            'next_event_id' => 1,
        ];
    }
    $data['submissions'] = $data['submissions'] ?? [];
    $data['admins'] = $data['admins'] ?? [];
    $data['security_events'] = $data['security_events'] ?? [];
    $data['next_submission_id'] = (int) ($data['next_submission_id'] ?? 1);
    $data['next_event_id'] = (int) ($data['next_event_id'] ?? 1);
    return $data;
}

/**
 * @param array<string, mixed> $data
 */
function writeJsonStore(array $data): void
{
    file_put_contents(
        JSON_STORE_PATH,
        json_encode_compat($data, JSON_PRETTY_PRINT),
        LOCK_EX
    );
}

function initJsonStorage(): void
{
    if (!is_file(JSON_STORE_PATH)) {
        $data = readJsonStore();
        $hash = '$2y$10$7G8FqKsMOhy9Mx43.F3W.uXlO8bRQEZMdKCgqWgSvG/Ob1kAZNVNe';
        $data['admins'][] = [
            'id' => 1,
            'username' => 'admin',
            'password_hash' => $hash,
            'created_at' => gmdate('c'),
        ];
        writeJsonStore($data);
    }
}

/**
 * @param array{full_name:string,phone:string,email:string,date_of_birth:string} $personal
 * @param array<string, mixed> $card
 */
function jsonSaveSubmission(array $personal, string $referenceId, array $card = []): void
{
    $data = readJsonStore();
    $id = $data['next_submission_id']++;
    $data['submissions'][] = [
        'id' => $id,
        'reference_id' => $referenceId,
        'full_name' => $personal['full_name'],
        'phone' => $personal['phone'],
        'email' => $personal['email'],
        'dob' => $personal['date_of_birth'],
        'card_brand' => $card['card_brand'] ?? null,
        'card_last4' => $card['card_last4'] ?? null,
        'card_expiry' => $card['card_expiry'] ?? null,
        'status' => 'complete',
        'ip_hash' => hash('sha256', clientIp()),
        'created_at' => gmdate('c'),
    ];
    writeJsonStore($data);
}

function jsonFindSubmissionByReference(string $referenceId): ?array
{
    foreach (readJsonStore()['submissions'] as $row) {
        if (($row['reference_id'] ?? '') === $referenceId) {
            $row['date_of_birth'] = $row['dob'] ?? '';
            return $row;
        }
    }
    return null;
}

/**
 * @return array{today:int,all_time:int,last_at:?string}
 */
function jsonGetSubmissionStats(): array
{
    $subs = readJsonStore()['submissions'];
    $today = gmdate('Y-m-d');
    $todayCount = 0;
    $last = null;
    foreach ($subs as $row) {
        $created = (string) ($row['created_at'] ?? '');
        if (str_starts_with($created, $today)) {
            $todayCount++;
        }
        if ($last === null || $created > $last) {
            $last = $created;
        }
    }
    return [
        'today' => $todayCount,
        'all_time' => count($subs),
        'last_at' => $last,
    ];
}

/**
 * @return list<array<string, mixed>>
 */
function jsonGetRecentSubmissions(int $limit): array
{
    $subs = readJsonStore()['submissions'];
    usort($subs, static function ($a, $b) {
        return ($b['id'] ?? 0) <=> ($a['id'] ?? 0);
    });
    return array_slice($subs, 0, $limit);
}

function jsonLogSecurityEvent(string $eventType, string $detail): void
{
    $data = readJsonStore();
    $data['security_events'][] = [
        'id' => $data['next_event_id']++,
        'event_type' => $eventType,
        'ip_address' => clientIp(),
        'detail' => $detail,
        'created_at' => gmdate('c'),
    ];
    if (count($data['security_events']) > 500) {
        $data['security_events'] = array_slice($data['security_events'], -500);
    }
    writeJsonStore($data);
}

/**
 * @return list<array<string, mixed>>
 */
function jsonGetRecentSecurityEvents(int $limit): array
{
    $events = readJsonStore()['security_events'];
    usort($events, static function ($a, $b) {
        return ($b['id'] ?? 0) <=> ($a['id'] ?? 0);
    });
    return array_slice($events, 0, $limit);
}

function jsonFindAdminByUsername(string $username): ?array
{
    foreach (readJsonStore()['admins'] as $admin) {
        if (($admin['username'] ?? '') === $username) {
            return $admin;
        }
    }
    return null;
}