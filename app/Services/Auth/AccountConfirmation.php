<?php

declare(strict_types=1);

namespace Kami\Cocktail\Services\Auth;

/**
 * Builds and verifies the "hash" part of account confirmation links.
 *
 * The hash is an HMAC-SHA256 signature over the user ID, email address and an
 * expiry timestamp, keyed with the application key. It must not be derivable
 * from publicly known values (an old sha1(email) implementation allowed
 * anyone to confirm an account for an email address they do not own).
 */
final class AccountConfirmation
{
    private const TTL_SECONDS = 7 * 24 * 60 * 60;

    public static function makeHash(int $userId, string $email): string
    {
        $expiresAt = time() + self::TTL_SECONDS;

        return $expiresAt . '.' . self::signature($userId, $email, $expiresAt);
    }

    public static function verifyHash(int $userId, string $email, string $hash): bool
    {
        $parts = explode('.', $hash, 2);
        if (count($parts) !== 2 || !ctype_digit($parts[0])) {
            return false;
        }

        $expiresAt = (int) $parts[0];
        if ($expiresAt < time()) {
            return false;
        }

        return hash_equals(self::signature($userId, $email, $expiresAt), $parts[1]);
    }

    private static function signature(int $userId, string $email, int $expiresAt): string
    {
        return hash_hmac('sha256', implode('|', ['account-confirmation', $userId, $email, $expiresAt]), (string) config('app.key'));
    }
}
