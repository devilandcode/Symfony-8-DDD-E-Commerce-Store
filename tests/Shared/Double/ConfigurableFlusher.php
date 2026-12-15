<?php

declare(strict_types=1);

namespace App\Tests\Shared\Double;

use App\Shared\Application\FlusherInterface;
use Doctrine\DBAL\Driver\Exception as DriverException;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

final class ConfigurableFlusher implements FlusherInterface
{
    private function __construct(private readonly ?\Throwable $failure)
    {
    }

    public static function succeeding(): self
    {
        return new self(null);
    }

    public static function failingWithUniqueViolation(): self
    {
        return new self(new UniqueConstraintViolationException(new class('duplicate key') extends \Exception implements DriverException {
            public function getSQLState(): ?string
            {
                return '23505';
            }
        }, null));
    }

    public static function failingWith(\Throwable $failure): self
    {
        return new self($failure);
    }

    public function commit(): void
    {
        if (null !== $this->failure) {
            throw $this->failure;
        }
    }
}
