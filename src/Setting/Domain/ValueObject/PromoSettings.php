<?php

declare(strict_types=1);

namespace App\Setting\Domain\ValueObject;

use App\Setting\Domain\Enum\SettingSectionKey;

/**
 * The single store-wide promo code. While active it needs a code and a whole percentage of 1..100.
 * Codes are matched trimmed and case-insensitively.
 */
final readonly class PromoSettings implements SettingsData
{
    public const int MIN_PERCENTAGE = 1;
    public const int MAX_PERCENTAGE = 100;

    public string $title;
    public string $code;

    public function __construct(
        string $title = '',
        string $code = '',
        public ?int $percentage = null,
        public bool $isActive = false,
    ) {
        $this->title = trim($title);
        $this->code = trim($code);

        if (null !== $percentage && ($percentage < self::MIN_PERCENTAGE || $percentage > self::MAX_PERCENTAGE)) {
            throw new \InvalidArgumentException(sprintf(
                'The promo percentage must be between %d and %d.',
                self::MIN_PERCENTAGE,
                self::MAX_PERCENTAGE,
            ));
        }

        if ($isActive && '' === $this->code) {
            throw new \InvalidArgumentException('An active promo needs a code.');
        }

        if ($isActive && null === $percentage) {
            throw new \InvalidArgumentException('An active promo needs a percentage.');
        }
    }

    public static function fromArray(array $data): self
    {
        $percentage = $data['percentage'] ?? null;
        if (\is_string($percentage) && 1 === preg_match('/\A\d+\z/', trim($percentage))) {
            $percentage = (int) trim($percentage);
        }

        if (null !== $percentage && !\is_int($percentage)) {
            throw new \InvalidArgumentException('The "percentage" setting must be an integer.');
        }

        $isActive = $data['is_active'] ?? false;
        if (!\is_bool($isActive)) {
            throw new \InvalidArgumentException('The "is_active" setting must be a boolean.');
        }

        return new self(
            self::stringValue($data, 'title'),
            self::stringValue($data, 'code'),
            $percentage,
            $isActive,
        );
    }

    public function sectionKey(): SettingSectionKey
    {
        return SettingSectionKey::PROMO;
    }

    /** True when the promo is active and the given input is its code (trimmed, case-insensitive). */
    public function accepts(string $code): bool
    {
        $code = trim($code);

        return $this->isActive && '' !== $code && mb_strtolower($code) === mb_strtolower($this->code);
    }

    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'code' => $this->code,
            'percentage' => $this->percentage,
            'is_active' => $this->isActive,
        ];
    }

    private static function stringValue(array $data, string $key): string
    {
        $value = $data[$key] ?? '';

        if (null === $value) {
            return '';
        }

        if (!\is_string($value)) {
            throw new \InvalidArgumentException(sprintf('The "%s" setting must be a string.', $key));
        }

        return $value;
    }
}
