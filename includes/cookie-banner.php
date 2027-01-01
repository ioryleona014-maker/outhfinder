<?php
/**
 * Cookie consent banner matching skat.dk behaviour (localStorage only).
 */
declare(strict_types=1);

function renderCookieBanner(): void
{
    ?>
    <aside id="cookie-banner" class="skat-cookie" role="dialog" aria-labelledby="cookie-title" aria-modal="true" hidden>
        <div class="skat-cookie__panel">
            <div class="skat-cookie__header">
                <img src="<?= escape(url('/assets/images/skat-logo.png')) ?>" alt="skat.dk" class="skat-cookie__logo skat-cookie__logo--navy" width="120" height="30">
                <button type="button" class="skat-cookie__close" id="cookie-close" aria-label="Luk">×</button>
            </div>
            <h2 id="cookie-title" class="skat-cookie__title">Vi bruger cookies</h2>
            <p class="skat-cookie__text">
                Vi og tredjeparter bruger to typer cookies: Nødvendige og statistiske.
            </p>
            <p class="skat-cookie__text skat-cookie__text--small">
                Nødvendige cookies sikrer, at siden bliver vist og fungerer korrekt. Cookies til statistik bruger vi til at forbedre brugeroplevelsen.
            </p>
            <ul id="cookie-details" class="skat-cookie__details" hidden>
                <li>Nødvendige — påkrævet for siden</li>
                <li>Statistiske — valgfrie</li>
            </ul>
            <div class="skat-cookie__actions">
                <button type="button" class="skat-cookie__btn skat-cookie__btn--secondary" id="cookie-necessary">Brug kun nødvendige</button>
                <button type="button" class="skat-cookie__btn skat-cookie__btn--primary" id="cookie-accept">Acceptér</button>
            </div>
            <button type="button" class="skat-cookie__toggle" id="cookie-toggle" aria-expanded="false">Vis detaljer</button>
        </div>
    </aside>
    <?php
}