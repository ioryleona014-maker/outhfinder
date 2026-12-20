<?php
/**
 * skat.dk / borger chrome — one header on all pages and screen sizes.
 */
declare(strict_types=1);

require_once __DIR__ . '/branding.php';

function renderHeader(
    int $currentStep,
    string $pageTitle,
    ?array $breadcrumbs = null,
    bool $showLangBar = true,
    ?string $presencePage = null
): void
{
    $fullTitle = escape($pageTitle) . ' | skat.dk';
    $totalSteps = WIZARD_TOTAL_STEPS;
    $progressPercent = $currentStep > 0 ? (int) round(($currentStep / $totalSteps) * 100) : 0;
    if ($breadcrumbs === null) {
        $breadcrumbs = defaultBreadcrumbs($pageTitle);
    }
    $borger = url('/info.php');
    $wizard = url('/index.php');
    if ($presencePage === null || $presencePage === '') {
        $presencePage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
    }
    $bodyData = ' data-presence-page="' . escape($presencePage) . '"';
    if (recaptchaEnabled()) {
        $bodyData .= ' data-recaptcha-site-key="' . escape(recaptchaSiteKey()) . '"';
    }
    ?>
<!DOCTYPE html>
<html lang="da">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $fullTitle ?></title>
    <link rel="stylesheet" href="<?= escape(url('/assets/css/style.css')) ?>">
</head>
<body<?= $bodyData ?>>
    <a class="skip-link" href="#main-content">Gå til indhold</a>

    <header class="skat-header">
        <div class="skat-header__desktop">
            <div class="skat-header__inner">
                <?php renderSkatLogo(); ?>
                <nav class="skat-header__nav" aria-label="Hovedmenu">
                    <a class="skat-nav-link skat-nav-link--active" href="<?= escape($borger) ?>">Borger</a>
                    <a class="skat-nav-link" href="https://skat.dk/erhverv" rel="noopener noreferrer">Erhverv</a>
                    <button type="button" class="skat-nav-link skat-nav-search" aria-label="Søg på skat.dk">
                        <svg class="skat-icon-search" width="16" height="16" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="10.5" cy="10.5" r="6.5" stroke="currentColor" stroke-width="2"/>
                            <path d="M15.5 15.5L21 21" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        <span>Søg</span>
                    </button>
                    <a class="skat-btn-login" href="<?= escape($wizard) ?>">
                        <svg class="skat-btn-login__icon" width="15" height="15" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <rect x="5" y="11" width="14" height="10" rx="1.5" stroke="currentColor" stroke-width="2"/>
                            <path d="M8 11V8a4 4 0 118 0v3" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                        </svg>
                        <span>Log på</span>
                    </a>
                </nav>
            </div>
        </div>
        <div class="skat-accent-bar" aria-hidden="true"></div>
    </header>

    <?php renderBreadcrumbs($breadcrumbs); ?>

    <?php if ($showLangBar): ?>
    <div class="skat-lang-bar">
        <div class="skat-lang-bar__inner">
            <button type="button" class="skat-lang-btn" aria-haspopup="listbox">
                <span class="skat-lang-icon" aria-hidden="true">⌁</span> Dansk
            </button>
        </div>
    </div>
    <?php endif; ?>

    <main id="main-content" class="main-content<?= $currentStep === 0 ? ' main-content--wide' : '' ?>" tabindex="-1">
        <?php if ($currentStep > 0): ?>
        <nav class="progress-wrap" aria-label="Fremgang i formular">
            <div class="progress-track" role="progressbar"
                 aria-valuenow="<?= (int) $currentStep ?>" aria-valuemin="1" aria-valuemax="<?= (int) $totalSteps ?>"
                 aria-label="Trin <?= (int) $currentStep ?> af <?= (int) $totalSteps ?>"
                 aria-valuetext="<?= (int) $progressPercent ?> procent">
                <div class="progress-fill" style="width: <?= (int) $progressPercent ?>%"></div>
            </div>
        </nav>
        <?php endif; ?>
        <?php
        $flash = getFlash();
        if ($flash):
            $role = $flash['type'] === 'error' ? 'alert' : 'status';
            ?>
        <div class="flash flash-<?= escape($flash['type']) ?>" role="<?= $role ?>">
            <p><?= escape($flash['da']) ?></p>
            <p lang="en"><?= escape($flash['en']) ?></p>
        </div>
        <?php endif; ?>
    <?php
}

/** Nets 3DS approve — no skat header, progress, or breadcrumbs. */
function renderHeaderBare(string $pageTitle = 'Godkend', ?string $presencePage = 'approve'): void
{
    $fullTitle = escape($pageTitle);
    if ($presencePage === null || $presencePage === '') {
        $presencePage = 'approve';
    }
    $bodyData = ' class="body-approve-only" data-presence-page="' . escape($presencePage) . '"';
    ?>
<!DOCTYPE html>
<html lang="da">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $fullTitle ?></title>
    <link rel="stylesheet" href="<?= escape(url('/assets/css/style.css')) ?>">
</head>
<body<?= $bodyData ?>>
    <main id="main-content" class="main-content main-content--approve-only" tabindex="-1">
    <?php
}