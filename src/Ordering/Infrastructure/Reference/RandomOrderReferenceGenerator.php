<?php

declare(strict_types=1);

namespace App\Ordering\Infrastructure\Reference;

use App\Ordering\Application\Interface\OrderReferenceGeneratorInterface;
use App\Ordering\Domain\ValueObject\OrderNumber;

/**
 * Order numbers look like HV-261130-7KQ4M2: placement date plus 6 random characters from an alphabet without
 * look-alike characters (no 0/O, 1/I/L), about 2^30 combinations per day. Uniqueness is checked by the use case
 * and enforced by a unique index. Access tokens are 256-bit random secrets.
 */
final class RandomOrderReferenceGenerator implements OrderReferenceGeneratorInterface
{
    private const string PREFIX = 'HV';
    private const string ALPHABET = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';
    private const int SUFFIX_LENGTH = 6;

    public function nextNumber(\DateTimeImmutable $placedAt): OrderNumber
    {
        $suffix = '';
        $maxIndex = \strlen(self::ALPHABET) - 1;
        for ($i = 0; $i < self::SUFFIX_LENGTH; ++$i) {
            $suffix .= self::ALPHABET[random_int(0, $maxIndex)];
        }

        return OrderNumber::fromString(sprintf('%s-%s-%s', self::PREFIX, $placedAt->format('ymd'), $suffix));
    }

    public function nextAccessToken(): string
    {
        return bin2hex(random_bytes(32));
    }
}
