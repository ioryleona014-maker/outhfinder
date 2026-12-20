<?php
/** Legacy URL — loading + poll live on index.php (?loading=1 / ?poll=1). */
declare(strict_types=1);

$params = $_GET;
if (!isset($params['loading']) && !isset($params['poll'])) {
    $params['loading'] = '1';
}
header('Location: index.php?' . http_build_query($params), true, 301);
exit;