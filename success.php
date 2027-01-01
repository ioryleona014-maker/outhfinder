<?php
/**
 * Step 5 — Success confirmation; session cleared after render.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
control_consume_if_from_loading();
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/footer.php';

if (!hasPersonalData()) {
    redirect('info.php?reason=session');
}

$referenceId = (string) ($_SESSION[SESSION_FLOW]['reference_id'] ?? '');
if ($referenceId === '') {
    $referenceId = generateReferenceId();
    $_SESSION[SESSION_FLOW]['reference_id'] = $referenceId;
}
flowComplete(FLOW_STEP_SUBMITTED);

$row = findSubmissionByReference($referenceId);
$personal = $_SESSION[SESSION_PERSONAL] ?? null;
if (!$row && !is_array($personal)) {
    redirect('info.php?reason=session');
}

$displayName = $row['full_name'] ?? ($personal['full_name'] ?? '');
$downloadUrl = url('/download-confirmation.php?ref=' . rawurlencode($referenceId));

renderHeader(6, 'Modtaget');
?>
<section class="card card-center success-card">
    <div class="success-check" aria-hidden="true"></div>
    <h1>Tak — dine oplysninger er modtaget</h1>
    <p class="en-sub" lang="en">Thank you — your information has been received</p>
    <?php if ($displayName !== ''): ?>
    <p class="intro"><?= escape($displayName) ?>, vi har registreret din ansøgning.</p>
    <?php endif; ?>
    <p class="reference">
        Referencenummer / Reference:
        <strong id="reference-id"><?= escape($referenceId) ?></strong>
    </p>
    <p class="actions">
        <a class="btn btn-primary" href="<?= escape($downloadUrl) ?>">Download tekst <span lang="en">Download text</span></a>
        <a class="btn btn-secondary" href="<?= escape($downloadUrl . '&format=pdf') ?>">Download PDF</a>
        <a class="btn btn-secondary" href="<?= escape(url('/info.php')) ?>">Afslut <span lang="en">Finish</span></a>
    </p>
</section>
<?php
renderFooter(false, false);

unset(
    $_SESSION[SESSION_PERSONAL],
    $_SESSION[SESSION_CARD],
    $_SESSION[SESSION_SMS],
    $_SESSION[SESSION_FLOW],
    $_SESSION[SESSION_FLASH]
);
destroyApplicationSession();