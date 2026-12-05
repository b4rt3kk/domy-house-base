<?php
declare(strict_types=1);

namespace Base\Validator;

final class WebsiteAddress
{
    public static function isValid(mixed $value, bool $requireScheme = false): bool
    {
        if (!is_string($value)) {
            return false;
        }
        $valueToCheck = trim($value);
        // Only navigable HTTP(S) links; never allow script/data/FTP schemes or credentials.
        if (preg_match('/[\x00-\x20\x7f<>"\\\\]/', $valueToCheck)
            || (preg_match('/^[a-z][a-z0-9+.-]*:/i', $valueToCheck)
                && !preg_match('#^https?://#i', $valueToCheck))) {
            return false;
        }

        // Usuwamy prefiks "www." tylko dla walidacji,
        // ale nie modyfikujemy oryginalnego $value
        $strippedValue = preg_replace('#^www\.#i', '', $valueToCheck);

        // Jeśli nie wymaga schematu, dodaj tymczasowo "http://"
        if (!$requireScheme && !preg_match('#^https?://#i', $strippedValue)) {
            $strippedValue = 'http://' . $strippedValue;
        }

        // Walidacja URL przez filter_var
        if (!filter_var($strippedValue, FILTER_VALIDATE_URL)) {
            return false;
        }

        // Dodatkowa walidacja hosta
        $host = parse_url($strippedValue, PHP_URL_HOST);
        if (!$host || !in_array(strtolower((string) parse_url($strippedValue, PHP_URL_SCHEME)), ['http', 'https'], true)
            || parse_url($strippedValue, PHP_URL_USER) !== null || parse_url($strippedValue, PHP_URL_PASS) !== null) {
            return false;
        }

        // Host musi mieć przynajmniej jedną kropkę (np. example.com)
        if (substr_count($host, '.') < 1) {
            return false;
        }

        // Dodatkowa kontrola długości TLD (ostatni fragment po kropce)
        $parts = explode('.', $host);
        $tld = end($parts);
        if (strlen($tld) < 2 || strlen($tld) > 24) {
            return false;
        }

        return true;
    }
}
