<?php
/**
 * Server-side validation, regex checks, date calculations, and formatting helpers.
 * Mirrors the client-side JavaScript validation rules so every input is checked twice.
 */

const MAX_RENTAL_DAYS = 30;

/**
 * Remove spaces, parentheses, and dashes from a phone number before regex matching.
 */
function normalizePhone(string $phone): string
{
    return preg_replace('/[\s()-]+/', '', trim($phone)) ?? '';
}

/**
 * Validate a customer's full name (2 to 80 letters/spaces/common name punctuation).
 * Returns an empty string when valid, or a friendly error message.
 */
function validateFullName(string $name): string
{
    $trimmed = trim($name);
    if ($trimmed === '' || !preg_match('/^[\p{L}][\p{L}\s\'.-]{1,79}$/u', $trimmed)) {
        return 'Enter your full name (2 to 80 characters, starting with a letter).';
    }
    return '';
}

/**
 * Validate an email address with a regular expression and RFC length limit.
 */
function validateEmail(string $email): string
{
    $trimmed = trim($email);
    if ($trimmed === '' || strlen($trimmed) > 254 || !preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $trimmed)) {
        return 'Enter a valid email address.';
    }
    return '';
}

/**
 * Validate an Egyptian mobile number (010, 011, 012, or 015, optional +20 or 0 prefix).
 */
function validateEgyptianPhone(string $phone): string
{
    $normalized = normalizePhone($phone);
    if ($normalized === '' || !preg_match('/^(?:\+?20|0)?1[0125]\d{8}$/', $normalized)) {
        return 'Enter a valid Egyptian mobile number (e.g. 01012345678).';
    }
    return '';
}

/**
 * Validate password strength (at least 8 chars, at least one letter and one number).
 */
function validatePassword(string $password): string
{
    if (strlen($password) < 8) {
        return 'Use at least 8 characters.';
    }
    if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        return 'Include at least one letter and one number.';
    }
    return '';
}

/**
 * Check whether a string is a real YYYY-MM-DD calendar date.
 */
function validateIsoDate(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    [$year, $month, $day] = array_map('intval', explode('-', $date));
    return checkdate($month, $day, $year);
}

/**
 * Return today's date in YYYY-MM-DD format.
 */
function todayIsoDate(): string
{
    return date('Y-m-d');
}

/**
 * Add a number of calendar days to a YYYY-MM-DD date string using UTC.
 */
function addDaysToIsoDate(string $isoDate, int $days): string
{
    $dt = new DateTimeImmutable($isoDate, new DateTimeZone('UTC'));
    return $dt->modify(($days >= 0 ? '+' : '') . $days . ' days')->format('Y-m-d');
}

/**
 * Calculate the whole number of calendar days between pickup and return dates in UTC.
 */
function calculateRentalDays(string $pickupDate, string $returnDate): int
{
    if (!validateIsoDate($pickupDate) || !validateIsoDate($returnDate)) {
        return 0;
    }
    $pickup = new DateTimeImmutable($pickupDate, new DateTimeZone('UTC'));
    $return = new DateTimeImmutable($returnDate, new DateTimeZone('UTC'));
    $diff = $pickup->diff($return);
    $days = (int) $diff->format('%r%a');
    return $days;
}

/**
 * Validate pickup and return dates (today or later, return after pickup, max 30 days).
 */
function validateRentalDates(string $pickupDate, string $returnDate): string
{
    if ($pickupDate === '' || $returnDate === '') {
        return 'Choose both pickup and return dates.';
    }
    if (!validateIsoDate($pickupDate) || !validateIsoDate($returnDate)) {
        return 'Enter valid dates in YYYY-MM-DD format.';
    }
    if ($pickupDate < todayIsoDate()) {
        return 'Pickup date cannot be in the past.';
    }
    $days = calculateRentalDays($pickupDate, $returnDate);
    if ($days < 1) {
        return 'Return date must be after the pickup date.';
    }
    if ($days > MAX_RENTAL_DAYS) {
        return 'Rental requests are limited to ' . MAX_RENTAL_DAYS . ' days.';
    }
    return '';
}

/**
 * Safely escape text for XHTML output.
 */
function escapeHtml(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

/**
 * Format a numeric amount with currency code (e.g. "EGP 2,200").
 */
function formatCurrency(int|float $amount, string $currency = 'EGP'): string
{
    return escapeHtml($currency) . ' ' . number_format((float) $amount, 0, '.', ',');
}

/**
 * Format a YYYY-MM-DD date into a readable label (e.g. "25 Dec 2026").
 */
function formatDisplayDate(string $isoDate): string
{
    if (!validateIsoDate($isoDate)) {
        return '—';
    }
    $dt = new DateTimeImmutable($isoDate, new DateTimeZone('UTC'));
    return $dt->format('j M Y');
}
