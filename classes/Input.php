<?php

final class Input
{
    public const TITLE_LIMIT = 120;
    public const BODY_LIMIT = 2000;
    public const VALUE_LIMIT = 80;
    public const DISPLAY_LIMIT = 60;
    public const BIO_LIMIT = 240;
    public const LINK_LIMIT = 500;
    public const COMMENT_LIMIT = 500;
    public const MESSAGE_LIMIT = 600;
    public const PASSWORD_MIN = 8;
    public const PASSWORD_BYTE_LIMIT = 72;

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

    public static function email(mixed $raw): string
    {
        $email = strtolower(self::text($raw, 'Email address', 254));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new DomainException('Enter a valid email address.');
        }
        return $email;
    }

    public static function password(mixed $raw, int $min = 1): string
    {
        if (!is_string($raw) || strlen($raw) > self::PASSWORD_BYTE_LIMIT || str_contains($raw, "\0") || preg_match_all('/./us', $raw) < $min) {
            throw new DomainException("Password needs at least $min characters and must fit within " . self::PASSWORD_BYTE_LIMIT . " bytes.");
        }
        return $raw;
    }
}
