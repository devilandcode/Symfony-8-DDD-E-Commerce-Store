<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Form\Checkout;

use App\Ordering\Application\Delivery\FrontUseCases\Output\PickupPointViewDTO;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\TelType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class CheckoutType extends AbstractType
{
    public const string CSRF_TOKEN_ID = 'checkout';

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var list<PickupPointViewDTO> $pickupPoints */
        $pickupPoints = $options['pickup_points'];
        $choices = [];
        foreach ($pickupPoints as $pickupPoint) {
            $choices[sprintf('%s: %s', $pickupPoint->name, $pickupPoint->address)] = $pickupPoint->id;
        }

        $builder
            ->add('firstName', TextType::class, ['label' => 'First name*'])
            ->add('lastName', TextType::class, ['label' => 'Last name*'])
            ->add('phone', TelType::class, ['label' => 'Phone*'])
            ->add('email', EmailType::class, ['label' => 'E-mail*'])
            ->add('pickupPoint', ChoiceType::class, [
                'label' => 'Choose a pickup point',
                'choices' => $choices,
                'expanded' => true,
                'multiple' => false,
                'invalid_message' => 'Please choose one of the listed pickup points.',
            ])
            ->add('comment', TextareaType::class, ['label' => 'Comment', 'required' => false])
            ->add('promoCode', TextType::class, ['label' => 'Promo code', 'required' => false])
            ->add('personalDataConsent', CheckboxType::class, ['label' => 'Consent to the processing of personal data']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CheckoutFormData::class,
            'csrf_token_id' => self::CSRF_TOKEN_ID,
            'pickup_points' => [],
            'attr' => ['novalidate' => 'novalidate'],
        ]);
        $resolver->setAllowedTypes('pickup_points', 'array');
    }
}
