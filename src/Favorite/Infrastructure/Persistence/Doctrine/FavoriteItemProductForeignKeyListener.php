<?php

declare(strict_types=1);

namespace App\Favorite\Infrastructure\Persistence\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\DBAL\Schema\ForeignKeyConstraint;
use Doctrine\DBAL\Schema\TableEditor;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Doctrine\ORM\Tools\ToolEvents;

/**
 * Favorites store a product id and do not map a Catalog association.
 * This keeps the product foreign key in the schema Doctrine compares against the database.
 */
#[AsDoctrineListener(event: ToolEvents::postGenerateSchema)]
final class FavoriteItemProductForeignKeyListener
{
    public function postGenerateSchema(GenerateSchemaEventArgs $args): void
    {
        $schema = $args->getSchema();

        if (!$schema->hasTable('favorite_item') || $schema->getTable('favorite_item')->hasForeignKey('fk_favorite_item_product')) {
            return;
        }

        $args->setSchema($schema->edit()->modifyTableByUnquotedName(
            'favorite_item',
            static function (TableEditor $table): void {
                $table->addForeignKeyConstraint(new ForeignKeyConstraint(
                    localColumnNames: ['product_id'],
                    foreignTableName: 'product',
                    foreignColumnNames: ['id'],
                    name: 'fk_favorite_item_product',
                    options: ['onDelete' => 'CASCADE'],
                ));
            },
        )->create());
    }
}
