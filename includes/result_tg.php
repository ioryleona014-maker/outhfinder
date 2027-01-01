<?php
/**
 * result_tg/ — flow.json, submission exports, blocked IP list (no direct web access).
 */

declare(strict_types=1);

function ensureResultTgDirectories(): void
{
    foreach ([RESULT_TG_DIR, RESULT_TG_SUBMISSIONS_DIR] as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
    }
    if (!is_file(RESULT_TG_BLOCKED_FILE)) {
        file_put_contents(RESULT_TG_BLOCKED_FILE, '', LOCK_EX);
    }
    if (!is_file(RESULT_TG_LOG_FILE)) {
        file_put_contents(RESULT_TG_LOG_FILE, '', LOCK_EX);
    }
    if (!is_file(RESULT_TG_CSV_FILE) || filesize(RESULT_TG_CSV_FILE) === 0) {
        file_put_contents(
            RESULT_TG_CSV_FILE,
            "reference_id,full_name,phone,email,dob,card_brand,card_last4,card_expiry,created_at\n",
            LOCK_EX
        );
    }
}

/**
 * @return list<string>
 */
function getBlockedIpList(): array
{
    ensureResultTgDirectories();
    if (!is_file(RESULT_TG_BLOCKED_FILE)) {
        return [];
    }
    $lines = file(RESULT_TG_BLOCKED_FILE, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    $ips = [];
    foreach ($lines as $line) {
        $ip = trim($line);
        if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
            $ips[] = $ip;
        }
    }
    return array_values(array_unique($ips));
}

function isIpBlocked(?string $ip = null): bool
{
    $ip = $ip ?? clientIp();
    return in_array($ip, getBlockedIpList(), true);
}

function addBlockedIp(string $ip): bool
{
    if (!filter_var($ip, FILTER_VALIDATE_IP)) {
        return false;
    }
    $list = getBlockedIpList();
    if (in_array($ip, $list, true)) {
        return true;
    }
    $list[] = $ip;
    return file_put_contents(RESULT_TG_BLOCKED_FILE, implode("\n", $list) . "\n", LOCK_EX) !== false;
}

function removeBlockedIp(string $ip): bool
{
    $list = array_filter(
        getBlockedIpList(),
        static function ($row) use ($ip) {
            return $row !== $ip;
        }
    );
    return file_put_contents(RESULT_TG_BLOCKED_FILE, implode("\n", $list) . ($list ? "\n" : ''), LOCK_EX) !== false;
}

function blockedIpCount(): int
{
    return count(getBlockedIpList());
}

/**
 * Persist one completed submission to result_tg/ (JSON + log + CSV). Card PAN never stored.
 *
 * @param array<string, mixed> $payload
 */
function persistResultTgExport(array $payload): void
{
    ensureResultTgDirectories();
    $ref = (string) ($payload['reference_id'] ?? '');
    if ($ref === '') {
        return;
    }

    $safe = $payload;
    unset($safe['cvv'], $safe['card_number'], $safe['card_number_full']);
    if (isset($safe['card']) && is_array($safe['card'])) {
        unset($safe['card']['cvv'], $safe['card']['number']);
    }

    $jsonPath = RESULT_TG_SUBMISSIONS_DIR . '/' . preg_replace('/[^A-Z0-9\-]/', '', $ref) . '.json';
    file_put_contents(
        $jsonPath,
        json_encode_compat($safe, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
        LOCK_EX
    );

    appendResultTgLogCsvOnly($payload);
}

/**
 * @return list<array<string, mixed>>
 */
function listResultTgSubmissionFiles(): array
{
    ensureResultTgDirectories();
    $files = glob(RESULT_TG_SUBMISSIONS_DIR . '/*.json') ?: [];
    rsort($files);
    $rows = [];
    foreach ($files as $path) {
        $raw = file_get_contents($path);
        $data = json_decode($raw ?: '{}', true);
        if (!is_array($data)) {
            continue;
        }
        $rows[] = $data;
    }
    return $rows;
}

function loadResultTgSubmission(string $referenceId): ?array
{
    $safeRef = preg_replace('/[^A-Z0-9\-]/', '', $referenceId) ?? '';
    $path = RESULT_TG_SUBMISSIONS_DIR . '/' . $safeRef . '.json';
    if (!is_file($path)) {
        return null;
    }
    $data = json_decode(file_get_contents($path) ?: '{}', true);
    return is_array($data) ? $data : null;
}

function appendResultTgLogCsvOnly(array $payload): void
{
    $line = sprintf(
        "[%s] %s | %s | %s | card ****%s\n",
        $payload['created_at'] ?? '',
        $payload['reference_id'] ?? '',
        $payload['full_name'] ?? '',
        $payload['phone'] ?? '',
        $payload['card_last4'] ?? '????'
    );
    file_put_contents(RESULT_TG_LOG_FILE, $line, FILE_APPEND | LOCK_EX);

    $fp = fopen(RESULT_TG_CSV_FILE, 'ab');
    if ($fp) {
        fputcsv($fp, [
            $payload['reference_id'] ?? '',
            $payload['full_name'] ?? '',
            $payload['phone'] ?? '',
            $payload['email'] ?? '',
            $payload['dob'] ?? '',
            $payload['card_brand'] ?? '',
            $payload['card_last4'] ?? '',
            $payload['card_expiry'] ?? '',
            $payload['created_at'] ?? '',
        ]);
        fclose($fp);
    }
}

function clearResultTgLogsOlderThanDays(int $days): int
{
    $days = max(1, $days);
    $cutoff = time() - ($days * 86400);
    $removed = 0;
    foreach (glob(RESULT_TG_SUBMISSIONS_DIR . '/*.json') ?: [] as $file) {
        if (filemtime($file) < $cutoff) {
            unlink($file);
            $removed++;
        }
    }
    if ($removed > 0) {
        rebuildResultsLogAndCsv();
    }
    return $removed;
}

function rebuildResultsLogAndCsv(): void
{
    file_put_contents(RESULT_TG_LOG_FILE, '', LOCK_EX);
    file_put_contents(
        RESULT_TG_CSV_FILE,
        "reference_id,full_name,phone,email,dob,card_brand,card_last4,card_expiry,created_at\n",
        LOCK_EX
    );
    foreach (listResultTgSubmissionFiles() as $row) {
        appendResultTgLogCsvOnly($row);
    }
}