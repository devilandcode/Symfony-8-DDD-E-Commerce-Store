<?php

declare(strict_types=1);

namespace App\Favorite\Infrastructure\Session;

use App\Customer\Infrastructure\Security\SecurityUser;
use App\Favorite\Application\Interface\FavoriteOwnerProviderInterface;
use App\Favorite\Domain\ValueObject\FavoriteOwner;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Session-backed favorite identity.
 *
 * - Authenticated customers own their list by user id.
 * - Guests get a random 256-bit secret stored in the session; only its SHA-256 digest reaches the database.
 *
 * The secret is created lazily on the first write, so anonymous visitors who never
 * touch favorites do not get a token. Reads never start a session that does not exist yet.
 */
final readonly class SessionFavoriteOwnerProvider implements FavoriteOwnerProviderInterface
{
    private const string SESSION_KEY = 'favorite.guest_secret';

    public function __construct(
        private RequestStack $requestStack,
        private Security $security,
    ) {
    }

    public function findCurrent(): ?FavoriteOwner
    {
        $user = $this->security->getUser();
        if ($user instanceof SecurityUser) {
            return FavoriteOwner::user($user->getId());
        }

        $request = $this->requestStack->getCurrentRequest();
        if (null === $request || !$request->hasSession() || !$request->hasPreviousSession()) {
            return null;
        }

        $secret = $request->getSession()->get(self::SESSION_KEY);

        return \is_string($secret) && '' !== $secret ? $this->guestOwner($secret) : null;
    }

    public function resolveCurrent(): FavoriteOwner
    {
        $owner = $this->findCurrent();
        if (null !== $owner) {
            return $owner;
        }

        $secret = bin2hex(random_bytes(32));
        $this->requestStack->getSession()->set(self::SESSION_KEY, $secret);

        return $this->guestOwner($secret);
    }

    private function guestOwner(string $secret): FavoriteOwner
    {
        return FavoriteOwner::guest(hash('sha256', $secret));
    }
}
