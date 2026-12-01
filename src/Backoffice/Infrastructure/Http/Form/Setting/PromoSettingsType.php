<?php

declare(strict_types=1);

namespace App\Backoffice\Infrastructure\Http\Form\Setting;

use App\Setting\Domain\ValueObject\PromoSettings;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Range;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

final class PromoSettingsType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Promo title',
                'required' => false,
                'constraints' => [new Length(max: 255)],
            ])
            ->add('code', TextType::class, [
                'label' => 'Promo code',
                'required' => false,
                'help' => 'Customers may enter the code in any letter case.',
                'constraints' => [new Length(max: 64)],
            ])
            ->add('percentage', IntegerType::class, [
                'label' => 'Discount, %',
                'required' => false,
                'help' => 'Whole percent from 1 to 100, applied to the products total after product discounts.',
                'constraints' => [new Range(min: PromoSettings::MIN_PERCENTAGE, max: PromoSettings::MAX_PERCENTAGE)],
            ])
            ->add('is_active', CheckboxType::class, ['label' => 'Active', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => null,
            'constraints' => [new Callback($this->validateActivePromo(...))],
        ]);
    }

    /** @param array<string, mixed>|null $data */
    public function validateActivePromo(?array $data, ExecutionContextInterface $context): void
    {
        if (true !== ($data['is_active'] ?? false)) {
            return;
        }

        if ('' === trim((string) ($data['code'] ?? ''))) {
            $context->buildViolation('An active promo needs a code.')->atPath('[code]')->addViolation();
        }

        if (null === ($data['percentage'] ?? null)) {
            $context->buildViolation('An active promo needs a percentage.')->atPath('[percentage]')->addViolation();
        }
    }
}
