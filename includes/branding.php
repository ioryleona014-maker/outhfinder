<?php
/**
 * skat.dk branding: header logo (crown + skat.dk) and footer emblem.
 */
declare(strict_types=1);

function skatAsset(string $file): string
{
    return url('/assets/images/' . $file);
}

/** Official skat.dk wordmark (crown | skat.dk) — white on navy header via CSS. */
function renderSkatLogo(): void
{
    $home = url('/index.php');
    $src = skatAsset('skat-logo.png');
    ?>
    <a class="skat-logo" href="<?= escape($home) ?>">
        <img
            class="skat-logo-full skat-logo-full--on-dark"
            src="<?= escape($src) ?>"
            width="280"
            height="60"
            alt="skat.dk"
        >
    </a>
    <?php
}

/** Footer: skat.dk wordmark + tagline row (skat.dk layout). */
function renderSkatFooterBrand(): void
{
    $src = skatAsset('skat-logo.png');
    ?>
    <div class="skat-footer__intro">
        <img
            class="skat-footer-logo skat-footer-logo--on-dark"
            src="<?= escape($src) ?>"
            width="280"
            height="60"
            alt="skat.dk"
        >
        <p class="skat-footer__tagline">Skat er ikke enkelt. Det er derfor, vi er her.</p>
    </div>
    <?php
}

/**
 * @param list<array{0:string,1:?string}> $crumbs [label, href|null]
 */
function renderBreadcrumbs(array $crumbs): void
{
    ?>
    <nav class="breadcrumb-bar" aria-label="Brødkrumme">
        <ol class="breadcrumb-list">
            <?php foreach ($crumbs as $i => $crumb):
                $label = (string) ($crumb[0] ?? '');
                $href = isset($crumb[1]) ? $crumb[1] : null;
                $isLast = ($i === count($crumbs) - 1);
                ?>
            <li class="breadcrumb-item">
                <?php if ($href && !$isLast): ?>
                <a href="<?= escape($href) ?>"><?= escape($label) ?></a>
                <?php else: ?>
                <span<?= $isLast ? ' aria-current="page"' : '' ?>><?= escape($label) ?></span>
                <?php endif; ?>
            </li>
            <?php endforeach; ?>
        </ol>
    </nav>
    <?php
}

function defaultBreadcrumbs(?string $current = null): array
{
    $crumbs = [
        ['Skat.dk', url('/index.php')],
        ['Borger', url('/info.php')],
    ];
    if ($current !== null && $current !== '' && $current !== 'Personlige oplysninger') {
        $crumbs[] = [$current, null];
    }
    return $crumbs;
}