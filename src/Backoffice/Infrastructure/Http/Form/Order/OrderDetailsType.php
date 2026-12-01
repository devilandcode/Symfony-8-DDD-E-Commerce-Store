<?php

declare(strict_types=1);

namespace App\Backoffice\Infrastructure\Http\Form\Order;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class OrderDetailsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('firstName', TextType::class)
            ->add('lastName', TextType::class)
            ->add('phone', TelType::class)
            ->add('email', EmailType::class, ['label' => 'E-mail'])
            ->add('deliveryId', ChoiceType::class, [
                'label' => 'Pickup point',
                'choices' => $options['pickup_points'],
                'help' => 'Only active pickup points can be chosen when the pickup point is changed.',
            ])
            ->add('comment', TextareaType::class, ['required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => OrderDetailsFormData::class,
            'pickup_points' => [],
        ]);
        $resolver->setAllowedTypes('pickup_points', 'array');
    }
}
