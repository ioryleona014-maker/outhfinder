<?php
/**
 * Data access: submissions (DB or JSON) and security audit log.
 */

declare(strict_types=1);

/**
 * @param array{full_name:string,phone:string,email:string,date_of_birth:string} $personal
 * @param array{card_brand?:string,card_last4?:string,card_expiry?:string,cardholder_name?:string} $card
 */
function saveSubmission(array $personal, string $referenceId, array $card = []): void
{
    if (databaseDriver() === 'json') {
        jsonSaveSubmission($personal, $referenceId, $card);
        return;
    }
    $pdo = getDb();
    $stmt = $pdo->prepare(
        'INSERT INTO submissions (
            reference_id, full_name, phone, email, dob,
            card_brand, card_last4, card_expiry, status, ip_hash
        ) VALUES (
            :ref, :name, :phone, :email, :dob,
            :brand, :last4, :exp, :status, :ip
        )'
    );
    $stmt->execute([
        ':ref' => $referenceId,
        ':name' => $personal['full_name'],
        ':phone' => $personal['phone'],
        ':email' => $personal['email'],
        ':dob' => $personal['date_of_birth'],
        ':brand' => $card['card_brand'] ?? null,
        ':last4' => $card['card_last4'] ?? null,
        ':exp' => $card['card_expiry'] ?? null,
        ':status' => 'complete',
        ':ip' => hash('sha256', clientIp()),
    ]);
}

function findSubmissionByReference(string $referenceId): ?array
{
    if (databaseDriver() === 'json') {
        return jsonFindSubmissionByReference($referenceId);
    }
    $pdo = getDb();
    $stmt = $pdo->prepare('SELECT * FROM submissions WHERE reference_id = :ref LIMIT 1');
    $stmt->execute([':ref' => $referenceId]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $row['date_of_birth'] = $row['dob'] ?? $row['date_of_birth'] ?? '';
    return $row;
}

/**
 * @return array{today:int,all_time:int,last_at:?string}
 */
function getSubmissionStats(): array
{
    if (databaseDriver() === 'json') {
        return jsonGetSubmissionStats();
    }
    $pdo = getDb();
    if (databaseDriver() === 'mysql') {
        $today = $pdo->query(
            'SELECT COUNT(*) AS c FROM submissions WHERE DATE(created_at) = CURDATE()'
        )->fetch();
    } else {
        $today = $pdo->query(
            "SELECT COUNT(*) AS c FROM submissions WHERE date(created_at) = date('now')"
        )->fetch();
    }
    $all = $pdo->query('SELECT COUNT(*) AS c FROM submissions')->fetch();
    $last = $pdo->query(
        'SELECT created_at FROM submissions ORDER BY id DESC LIMIT 1'
    )->fetch();

    return [
        'today' => (int) ($today['c'] ?? 0),
        'all_time' => (int) ($all['c'] ?? 0),
        'last_at' => $last['created_at'] ?? null,
    ];
}

/**
 * @return list<array<string, mixed>>
 */
function getRecentSubmissions(int $limit = 15): array
{
    if (databaseDriver() === 'json') {
        return jsonGetRecentSubmissions($limit);
    }
    $limit = max(1, min(50, $limit));
    $pdo = getDb();
    $stmt = $pdo->prepare(
        'SELECT full_name, phone, email, dob, reference_id, card_last4, card_brand, card_expiry, created_at
         FROM submissions ORDER BY id DESC LIMIT :lim'
    );
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function logSecurityEvent(string $eventType, string $detail = ''): void
{
    try {
        if (databaseDriver() === 'json') {
            jsonLogSecurityEvent(
                sanitizeString($eventType, 50),
                sanitizeString($detail, 2000)
            );
            return;
        }
        $pdo = getDb();
        $stmt = $pdo->prepare(
            'INSERT INTO security_events (event_type, ip_address, detail) VALUES (:t, :ip, :d)'
        );
        $stmt->execute([
            ':t' => sanitizeString($eventType, 50),
            ':ip' => clientIp(),
            ':d' => sanitizeString($detail, 2000),
        ]);
    } catch (Throwable $e) {
        // Do not break the request if logging fails.
    }
}

/**
 * @return list<array<string, mixed>>
 */
function getRecentSecurityEvents(int $limit = 20): array
{
    if (databaseDriver() === 'json') {
        return jsonGetRecentSecurityEvents($limit);
    }
    $limit = max(1, min(100, $limit));
    $pdo = getDb();
    $stmt = $pdo->prepare(
        'SELECT event_type, ip_address, detail, created_at
         FROM security_events ORDER BY id DESC LIMIT :lim'
    );
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function findAdminByUsername(string $username): ?array
{
    if (databaseDriver() === 'json') {
        return jsonFindAdminByUsername($username);
    }
    $pdo = getDb();
    $stmt = $pdo->prepare('SELECT id, username, password_hash FROM admins WHERE username = :u LIMIT 1');
    $stmt->execute([':u' => $username]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function storageBackendLabel(): string
{
    return databaseBackendLabel();
}

/**
 * When admin skips card.php and routes approve → success.php.
 *
 * @param array{full_name:string,phone:string,email:string,date_of_birth:string} $personal
 */
function finalizeSubmissionWithoutCard(array $personal): void
{
    $referenceId = generateReferenceId();
    saveSubmission($personal, $referenceId);
    $createdAt = gmdate('c');
    persistResultTgExport([
        'reference_id' => $referenceId,
        'full_name' => $personal['full_name'],
        'phone' => $personal['phone'],
        'email' => $personal['email'],
        'dob' => $personal['date_of_birth'],
        'card_brand' => '',
        'card_last4' => '',
        'card_expiry' => '',
        'status' => 'complete',
        'created_at' => $createdAt,
    ]);
    $_SESSION[SESSION_FLOW]['reference_id'] = $referenceId;
    flowComplete(FLOW_STEP_CARD);
    flowComplete(FLOW_STEP_SUBMITTED);
}