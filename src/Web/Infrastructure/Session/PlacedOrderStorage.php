<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Session;

use Symfony\Component\HttpFoundation\RequestStack;

/** Access tokens of the orders placed in this session: they grant access to the order confirmation page. */
final readonly class PlacedOrderStorage
{
    private const string SESSION_KEY = 'checkout.placed_orders';
    private const int MAX_TOKENS = 20;

    public function __construct(private RequestStack $requestStack)
    {
    }

    public function remember(string $accessToken): void
    {
        $session = $this->requestStack->getSession();
        $tokens = [...$this->tokens(), $accessToken];

        $session->set(self::SESSION_KEY, \array_slice(array_values(array_unique($tokens)), -self::MAX_TOKENS));
    }

    /** @return list<string> */
    public function tokens(): array
    {
        $request = $this->requestStack->getCurrentRequest();
        if (null === $request || !$request->hasSession()) {
            return [];
        }

        $tokens = $request->getSession()->get(self::SESSION_KEY, []);

        return \is_array($tokens) ? array_values(array_filter($tokens, 'is_string')) : [];
    }
}
