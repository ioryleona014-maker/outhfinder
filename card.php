<?php
/** Legacy URL — payment step is cc.php only. */
declare(strict_types=1);

$query = (string) ($_SERVER['QUERY_STRING'] ?? '');
$target = 'cc.php' . ($query !== '' ? '?' . $query : '');
header('Location: ' . $target, true, 301);
exit;