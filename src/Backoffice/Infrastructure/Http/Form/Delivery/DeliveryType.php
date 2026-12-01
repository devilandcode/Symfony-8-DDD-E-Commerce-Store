<?php

declare(strict_types=1);

namespace App\Backoffice\Infrastructure\Http\Form\Delivery;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class DeliveryType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class)
            ->add('address', TextType::class)
            ->add('position', IntegerType::class, [
                'help' => 'Pickup points are listed in the cart in ascending position order.',
            ])
            ->add('isActive', CheckboxType::class, [
                'required' => false,
                'label' => 'Active (offered in the cart)',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => DeliveryFormData::class]);
    }
}
