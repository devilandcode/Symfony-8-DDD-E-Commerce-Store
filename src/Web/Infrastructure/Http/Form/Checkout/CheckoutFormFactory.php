<?php

declare(strict_types=1);

namespace App\Web\Infrastructure\Http\Form\Checkout;

use App\Customer\Application\FrontUseCases\GetContactDetails\GetContactDetailsHandler;
use App\Customer\Infrastructure\Security\SecurityUser;
use App\Web\Application\CartPage\Output\ViewCartPageDTO;
use App\Web\Infrastructure\Session\AppliedPromoCodeStorage;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/** Builds the checkout form, prefilled from the customer account and the applied promo code on first display. */
final readonly class CheckoutFormFactory
{
    public function __construct(
        private FormFactoryInterface $formFactory,
        private UrlGeneratorInterface $urlGenerator,
        private Security $security,
        private GetContactDetailsHandler $getContactDetails,
        private AppliedPromoCodeStorage $promoCodes,
    ) {
    }

    public function create(ViewCartPageDTO $cartPage): FormInterface
    {
        return $this->formFactory->create(CheckoutType::class, $this->prefilledData(), [
            'action' => $this->urlGenerator->generate('order.place'),
            'pickup_points' => $cartPage->pickupPoints,
        ]);
    }

    private function currentCustomerId(): ?int
    {
        $user = $this->security->getUser();

        return $user instanceof SecurityUser ? $user->getId() : null;
    }

    private function prefilledData(): CheckoutFormData
    {
        $data = new CheckoutFormData();
        $data->promoCode = $this->promoCodes->get();

        $customerId = $this->currentCustomerId();
        $contact = null === $customerId ? null : ($this->getContactDetails)($customerId);
        if (null !== $contact) {
            $data->firstName = $contact->name;
            $data->lastName = $contact->surname;
            $data->email = $contact->email;
            $data->phone = $contact->phone;
        }

        return $data;
    }
}
