<?php

final class Input
{
    public const TITLE_LIMIT = 120;
    public const BODY_LIMIT = 2000;
    public const VALUE_LIMIT = 80;

    public static function text(mixed $raw, string $label, int $limit, bool $required = true): string
    {
        $value = is_string($raw) ? trim($raw) : '';
        $length = preg_match_all('/./us', $value);
        if (!is_string($raw) || $length === false || $length > $limit || ($required && $length === 0)) {
            throw new DomainException("$label must contain " . ($required ? '1' : '0') . " to $limit characters.");
        }
        return $value;
    }

    public static function id(mixed $raw): int
    {
        $id = is_string($raw) || is_int($raw)
            ? filter_var($raw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]])
            : false;
        if ($id === false) {
            throw new DomainException('Choose a valid record.');
        }
        return $id;
    }

    public static function choice(mixed $value, array $allowed): string
    {
        if (!in_array($value, $allowed, true)) throw new DomainException('Choose an available option.');
        return $value;
    }

    public static function username(mixed $raw): string
    {
        $username = self::text($raw, 'Username', 30);
        if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/D', $username)) {
            throw new DomainException('Use 3 to 30 letters, numbers or underscores for the username.');
        }
        return $username;
    }

    public static function password(mixed $raw, int $min = 1): string
    {
        if (!is_string($raw) || strlen($raw) > 72 || str_contains($raw, "\0") || preg_match_all('/./us', $raw) < $min) {
            throw new DomainException("Password needs at least $min characters and must fit within 72 bytes.");
        }
        return $raw;
    }
}
