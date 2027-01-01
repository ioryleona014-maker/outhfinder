<?php
/**
 * Payment card validation — Luhn, expiry; CVV validated in memory only (never stored).
 */

declare(strict_types=1);

function digitsOnly(string $value): string
{
    return preg_replace('/\D+/', '', $value) ?? '';
}

/**
 * ISO/IEC 7064 Mod 10, Luhn algorithm.
 */
function luhnValid(string $cardNumber): bool
{
    $digits = digitsOnly($cardNumber);
    if (strlen($digits) < 13 || strlen($digits) > 19) {
        return false;
    }
    $sum = 0;
    $alt = false;
    for ($i = strlen($digits) - 1; $i >= 0; $i--) {
        $n = (int) $digits[$i];
        if ($alt) {
            $n *= 2;
            if ($n > 9) {
                $n -= 9;
            }
        }
        $sum += $n;
        $alt = !$alt;
    }
    return $sum % 10 === 0;
}

function detectCardBrand(string $cardNumber): string
{
    $d = digitsOnly($cardNumber);
    if (preg_match('/^4/', $d)) {
        return 'Visa';
    }
    if (preg_match('/^(5[1-5]|2[2-7])/', $d)) {
        return 'Mastercard';
    }
    if (preg_match('/^3[47]/', $d)) {
        return 'Amex';
    }
    return 'Card';
}

/**
 * MM/YY must be a future month (end of month).
 */
function validateCardExpiry(string $mmyy): bool
{
    if (!preg_match('/^(0[1-9]|1[0-2])\/(\d{2})$/', trim($mmyy), $m)) {
        return false;
    }
    $month = (int) $m[1];
    $year = 2000 + (int) $m[2];
    $expiry = DateTime::createFromFormat('Y-m-d', sprintf('%04d-%02d-01', $year, $month));
    if (!$expiry) {
        return false;
    }
    $expiry->modify('last day of this month')->setTime(23, 59, 59);
    return $expiry >= new DateTime('now');
}

function validateCvv(string $cvv): bool
{
    $cvv = digitsOnly($cvv);
    return (bool) preg_match('/^\d{3,4}$/', $cvv);
}

function validateCardholderName(string $name): bool
{
    $name = trim($name);
    if (stringLength($name) < 2) {
        return false;
    }
    return (bool) preg_match('/^[\p{L}\p{M}\s\'.\-]+$/u', $name);
}

function maskCardLast4(string $cardNumber): string
{
    $d = digitsOnly($cardNumber);
    return substr($d, -4);
}