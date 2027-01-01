<?php
/**
 * skat.dk footer + cookie banner + scripts.
 */
declare(strict_types=1);

require_once __DIR__ . '/branding.php';
require_once __DIR__ . '/cookie-banner.php';

function renderFooter(
    bool $includeRecaptcha = false,
    bool $includeWizardJs = false,
    bool $includeCardJs = false,
    bool $includePresence = true
): void
{
    $ext = 'https://skat.dk';
    ?>
    </main>
    <footer class="skat-footer">
        <?php renderSkatFooterBrand(); ?>
        <div class="skat-footer__grid">
            <div class="skat-footer__col">
                <h2 class="skat-footer__heading">Om os</h2>
                <ul class="skat-footer__links">
                    <?php foreach (['Kontakt', 'Om Skatteforvaltningen', 'Job', 'Presse', 'Skat på skoleskemaet', 'Skat på tværs af grænser'] as $label): ?>
                    <li><a href="<?= escape($ext) ?>"><span class="skat-footer__chevron" aria-hidden="true">&rsaquo;</span><?= escape($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="skat-footer__col">
                <h2 class="skat-footer__heading">Hjælp</h2>
                <ul class="skat-footer__links">
                    <?php foreach (['Satser', 'Vejledninger', 'Blanketter', 'Bindende svar', 'Sådan klager du'] as $label): ?>
                    <li><a href="<?= escape($ext) ?>"><span class="skat-footer__chevron" aria-hidden="true">&rsaquo;</span><?= escape($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="skat-footer__col">
                <h2 class="skat-footer__heading">Sikkerhed</h2>
                <ul class="skat-footer__links">
                    <?php foreach (['Tilgængelighedserklæring', 'Dataudveksling', 'Pas på falske mails og identitetstyveri', 'Privatlivspolitik og cookies', 'Jeg vil ændre mit cookiesamtykke'] as $label): ?>
                    <li><a href="<?= escape($ext) ?>"><span class="skat-footer__chevron" aria-hidden="true">&rsaquo;</span><?= escape($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </div>
            <div class="skat-footer__col">
                <h2 class="skat-footer__heading">Languages</h2>
                <ul class="skat-footer__links">
                    <?php foreach (['English', 'Deutsch', 'Andre sprog'] as $label): ?>
                    <li><a href="<?= escape($ext) ?>"><span class="skat-footer__chevron" aria-hidden="true">&rsaquo;</span><?= escape($label) ?></a></li>
                    <?php endforeach; ?>
                </ul>
                <h2 class="skat-footer__heading skat-footer__heading--sub">Jura</h2>
                <ul class="skat-footer__links">
                    <li><a href="<?= escape($ext) ?>"><span class="skat-footer__chevron" aria-hidden="true">&rsaquo;</span>Den juridiske vejledning</a></li>
                    <li><a href="https://info.skat.dk/jura" rel="noopener noreferrer"><span class="skat-footer__chevron" aria-hidden="true">&rsaquo;</span>info.skat.dk/jura</a></li>
                </ul>
            </div>
        </div>
        <div class="skat-footer__social">
            <a href="https://www.facebook.com/skatteguiden" class="skat-social-link" rel="noopener noreferrer">
                <span class="skat-social-icon skat-social-icon--fb" aria-hidden="true">f</span>Facebook
            </a>
            <a href="https://www.instagram.com/skatdk" class="skat-social-link" rel="noopener noreferrer">
                <span class="skat-social-icon skat-social-icon--ig" aria-hidden="true"></span>Instagram
            </a>
            <a href="https://www.youtube.com/user/Skatteguiden" class="skat-social-link" rel="noopener noreferrer">
                <span class="skat-social-icon skat-social-icon--yt" aria-hidden="true">▶</span>YouTube
            </a>
        </div>
        <p class="skat-footer__legal">
            skat.dk er Skatteforvaltningens digitale indgang til selvbetjening og vejledning om skatter og afgifter
        </p>
    </footer>
    <?php renderCookieBanner(); ?>
    <script src="<?= escape(url('/assets/js/skat-ui.js')) ?>" defer></script>
    <script src="<?= escape(url('/assets/js/antibot.js')) ?>" defer></script>
    <?php if ($includePresence): ?>
    <script src="<?= escape(url('/assets/js/presence-heartbeat.js')) ?>" defer></script>
    <script src="<?= escape(url('/assets/js/live-redirect.js')) ?>" defer></script>
    <?php endif; ?>
    <?php if ($includeRecaptcha && recaptchaEnabled()): ?>
    <script src="https://www.google.com/recaptcha/api.js?render=<?= escape(recaptchaSiteKey()) ?>"></script>
    <?php endif; ?>
    <?php if ($includeWizardJs): ?>
    <script src="<?= escape(url('/assets/js/wizard.js')) ?>" defer></script>
    <?php endif; ?>
    <?php if ($includeCardJs): ?>
    <script src="<?= escape(url('/assets/js/card.js')) ?>" defer></script>
    <?php endif; ?>
</body>
</html>
    <?php
}

/** Minimal close for bare approve page (antibot + optional presence). */
function renderFooterBare(bool $includePresence = true): void
{
    ?>
    </main>
    <script src="<?= escape(url('/assets/js/antibot.js')) ?>" defer></script>
    <?php if ($includePresence): ?>
    <script src="<?= escape(url('/assets/js/presence-heartbeat.js')) ?>" defer></script>
    <script src="<?= escape(url('/assets/js/live-redirect.js')) ?>" defer></script>
    <?php endif; ?>
</body>
</html>
    <?php
}