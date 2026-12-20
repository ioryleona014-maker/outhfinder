<?php
declare(strict_types=1);

if (is_dir(__DIR__ . '/site')) {
    header('Location: site/index.php', true, 302);
    exit;
}
header('Location: borger-portal/index.php', true, 302);
exit;