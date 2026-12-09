<?php

declare(strict_types=1);

namespace App\Cart\Infrastructure\Persistence\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\DBAL\Schema\ForeignKeyConstraint;
use Doctrine\DBAL\Schema\TableEditor;
use Doctrine\ORM\Tools\Event\GenerateSchemaEventArgs;
use Doctrine\ORM\Tools\ToolEvents;

/**
 * The cart stores a product id and does not map a Catalog association.
 * This keeps the existing product foreign key in the schema Doctrine compares against the database.
 */
#[AsDoctrineListener(event: ToolEvents::postGenerateSchema)]
final class CartItemProductForeignKeyListener
{
    public function postGenerateSchema(GenerateSchemaEventArgs $args): void
    {
        $schema = $args->getSchema();

        if (!$schema->hasTable('cart_item') || $schema->getTable('cart_item')->hasForeignKey('fk_cart_item_product')) {
            return;
        }

        $args->setSchema($schema->edit()->modifyTableByUnquotedName(
            'cart_item',
            static function (TableEditor $table): void {
                $table->addForeignKeyConstraint(new ForeignKeyConstraint(
                    localColumnNames: ['product_id'],
                    foreignTableName: 'product',
                    foreignColumnNames: ['id'],
                    name: 'fk_cart_item_product',
                    options: ['onDelete' => 'CASCADE'],
                ));
            },
        )->create());
    }
}
