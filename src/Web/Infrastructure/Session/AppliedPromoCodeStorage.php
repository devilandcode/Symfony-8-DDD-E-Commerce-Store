<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Session;

use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Remembers the promo code the visitor applied in the cart, so it survives quantity changes and reloads.
 * Only the code is stored; it is validated again every time it is used.
 */
final readonly class AppliedPromoCodeStorage
{
    private const string SESSION_KEY = 'checkout.promo_code';

    public function __construct(private RequestStack $requestStack)
    {
    }

    public function get(): ?string
    {
        $request = $this->requestStack->getCurrentRequest();
        if (null === $request || !$request->hasSession() || !$request->hasPreviousSession()) {
            return null;
        }

        $code = $request->getSession()->get(self::SESSION_KEY);

        return \is_string($code) && '' !== $code ? $code : null;
    }

    public function remember(string $code): void
    {
        $this->requestStack->getSession()->set(self::SESSION_KEY, trim($code));
    }

    public function forget(): void
    {
        $request = $this->requestStack->getCurrentRequest();
        if (null !== $request && $request->hasSession()) {
            $request->getSession()->remove(self::SESSION_KEY);
        }
    }
}
