<?php

declare(strict_types=1);

namespace App\Favorite\Infrastructure\Persistence\Doctrine;

use App\Favorite\Domain\Entity\Favorite;
use App\Favorite\Domain\Repository\FavoriteRepositoryInterface;
use App\Favorite\Domain\ValueObject\FavoriteOwner;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;

final readonly class FavoriteRepository implements FavoriteRepositoryInterface
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function findByOwner(FavoriteOwner $owner): ?Favorite
    {
        $criteria = $owner->isGuest()
            ? ['guestToken' => $owner->getGuestToken()]
            : ['userId' => $owner->getUserId()];

        return $this->entityManager->getRepository(Favorite::class)->findOneBy($criteria);
    }

    public function lockByOwner(FavoriteOwner $owner): ?Favorite
    {
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('favorite')
            ->from(Favorite::class, 'favorite');

        if ($owner->isGuest()) {
            $queryBuilder
                ->where('favorite.guestToken = :guestToken')
                ->setParameter('guestToken', $owner->getGuestToken());
        } else {
            $queryBuilder
                ->where('favorite.userId = :userId')
                ->setParameter('userId', $owner->getUserId());
        }

        return $queryBuilder
            ->getQuery()
            ->setLockMode(LockMode::PESSIMISTIC_WRITE)
            ->setHint(Query::HINT_REFRESH, true)
            ->getOneOrNullResult();
    }

    public function save(Favorite $favorite): void
    {
        $this->entityManager->persist($favorite);
    }
}
