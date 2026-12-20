<?php
/**
 * Save / list visitor IP + country (used by visiteur.html).
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

$file = DATA_DIR . '/visiteurs.json';

/**
 * @return list<array{ip:string,country:string,t:string,ua:string,hits:int}>
 */
function visiteurs_read(string $file): array
{
    if (!is_file($file)) {
        return [];
    }
    $raw = @file_get_contents($file);
    if ($raw === false || $raw === '') {
        return [];
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

/**
 * @param list<array{ip:string,country:string,t:string,ua:string,hits:int}> $rows
 */
function visiteurs_write(string $file, array $rows): bool
{
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $json = json_encode_compat(array_values($rows));
    return @file_put_contents($file, $json . "\n", LOCK_EX) !== false;
}

$action = (string) ($_GET['action'] ?? $_POST['action'] ?? 'save');
$ip = control_normalize_ip(telegram_client_ip());
$ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 240);
$now = gmdate('Y-m-d H:i:s') . ' UTC';

if ($action === 'list') {
    $rows = visiteurs_read($file);
    usort($rows, static function ($a, $b) {
        return strcmp((string) ($b['t'] ?? ''), (string) ($a['t'] ?? ''));
    });
    echo json_encode_compat(['ok' => true, 'count' => count($rows), 'visitors' => $rows]);
    exit;
}

// default: save current visitor
$country = telegram_country($ip);
$rows = visiteurs_read($file);
$found = false;
foreach ($rows as $i => $row) {
    if (!is_array($row)) {
        continue;
    }
    if (control_normalize_ip((string) ($row['ip'] ?? '')) === $ip) {
        $rows[$i]['country'] = $country;
        $rows[$i]['t'] = $now;
        $rows[$i]['ua'] = $ua;
        $rows[$i]['hits'] = (int) ($row['hits'] ?? 1) + 1;
        $found = true;
        break;
    }
}
if (!$found) {
    $rows[] = [
        'ip' => $ip,
        'country' => $country,
        't' => $now,
        'ua' => $ua,
        'hits' => 1,
    ];
}
visiteurs_write($file, $rows);

// also append plain log line
$logLine = $now . "\t" . $ip . "\t" . $country . "\n";
@file_put_contents(DATA_DIR . '/visiteurs.txt', $logLine, FILE_APPEND | LOCK_EX);

echo json_encode_compat([
    'ok' => true,
    'ip' => $ip,
    'country' => $country,
    't' => $now,
    'count' => count($rows),
]);
exit;