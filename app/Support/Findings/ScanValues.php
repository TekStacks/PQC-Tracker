<?php

namespace App\Support\Findings;

/**
 * The scan fields a row is compared on, and how two values of one compare.
 */
final class ScanValues
{
    /** The scan fields a row is compared on. Scan date, scan tool and scan error are not. */
    public const array COMPARED = [
        'tls_version', 'cipher_suite', 'kex_group', 'pq_hybrid', 'cert_key_type', 'cert_key_bits', 'cert_sig_alg',
        'cert_issuer', 'cert_subject', 'cert_sans', 'cert_expires_on', 'chain_trusted',
    ];

    /**
     * Whether two values of the field say the same. Any two untrusted chain results are the same, since each script
     * words the reason its own way.
     */
    public static function same(string $field, mixed $one, mixed $other): bool
    {
        if ($field === 'chain_trusted' && self::untrusted($one) && self::untrusted($other)) {
            return true;
        }

        return $one === $other;
    }

    /**
     * Whether a chain result says the chain is not trusted.
     */
    private static function untrusted(mixed $value): bool
    {
        return is_string($value) && preg_match('/^no\b/i', $value) === 1;
    }
}
