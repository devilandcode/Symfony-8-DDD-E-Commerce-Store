<?php

declare(strict_types=1);

namespace App\Backoffice\Infrastructure\Http\Form\Order;

use App\Ordering\Domain\Enum\OrderStatus;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Offers only the transitions allowed from the current status; the Order aggregate still validates the transition. */
final class OrderStatusType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('status', EnumType::class, [
            'class' => OrderStatus::class,
            'choices' => $options['allowed_statuses'],
            'choice_label' => static fn (OrderStatus $status): string => $status->label(),
            'placeholder' => 'Choose the new status',
            'label' => 'New status',
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => OrderStatusFormData::class,
            'allowed_statuses' => [],
        ]);
        $resolver->setAllowedTypes('allowed_statuses', OrderStatus::class.'[]');
    }
}
