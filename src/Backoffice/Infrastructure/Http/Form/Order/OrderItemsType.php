<?php

declare(strict_types=1);

namespace App\Backoffice\Infrastructure\Http\Form\Order;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\CollectionType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class OrderItemsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('quantities', CollectionType::class, [
                'entry_type' => IntegerType::class,
                'entry_options' => ['label' => false, 'attr' => ['min' => 0]],
                'label' => false,
            ])
            ->add('addProductId', ChoiceType::class, [
                'label' => 'Add product',
                'required' => false,
                'placeholder' => 'Do not add a product',
                'choices' => $options['products'],
                'help' => 'A new item is added at the current catalog price; an existing item keeps its price snapshot.',
            ])
            ->add('addQuantity', IntegerType::class, [
                'label' => 'Quantity to add',
                'attr' => ['min' => 1],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => OrderItemsFormData::class,
            'products' => [],
        ]);
        $resolver->setAllowedTypes('products', 'array');
    }
}
