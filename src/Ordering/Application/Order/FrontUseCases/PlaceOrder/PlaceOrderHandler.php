<?php

declare(strict_types=1);

namespace App\Ordering\Application\Order\FrontUseCases\PlaceOrder;

use App\Ordering\Application\Exception\InsufficientStockException;
use App\Ordering\Application\Exception\PickupPointUnavailableException;
use App\Ordering\Application\Exception\ProductUnavailableException;
use App\Ordering\Application\Interface\CatalogStockInterface;
use App\Ordering\Application\Interface\CheckoutCartInterface;
use App\Ordering\Application\Interface\OrderPlacedNotifierInterface;
use App\Ordering\Application\Interface\OrderReferenceGeneratorInterface;
use App\Ordering\Application\Interface\PromoCodeProviderInterface;
use App\Ordering\Application\Order\FrontUseCases\Exception\EmptyCartException;
use App\Ordering\Application\Order\FrontUseCases\Exception\InvalidPromoCodeException;
use App\Ordering\Application\Order\FrontUseCases\Exception\PersonalDataConsentRequiredException;
use App\Ordering\Application\Order\FrontUseCases\Input\PlaceOrderDTO;
use App\Ordering\Application\Order\FrontUseCases\Output\PlacedOrderDTO;
use App\Ordering\Domain\Entity\Order;
use App\Ordering\Domain\Repository\DeliveryRepositoryInterface;
use App\Ordering\Domain\Repository\OrderRepositoryInterface;
use App\Ordering\Domain\ValueObject\AppliedPromo;
use App\Ordering\Domain\ValueObject\CustomerContact;
use App\Ordering\Domain\ValueObject\Money;
use App\Ordering\Domain\ValueObject\OrderLine;
use App\Ordering\Domain\ValueObject\OrderNumber;
use App\Shared\Application\TransactionInterface;

/**
 * Turns the current cart into an order in one transaction: the product rows are locked, prices and stock are read
 * under the lock, stock is withdrawn, the order is stored and the cart is cleared. Nothing submitted by the client
 * is trusted beyond identifiers and contact data: prices, totals and the promo are resolved on the server.
 *
 * Customer and store notifications are requested only after that transaction commits, using the contact and comment
 * stored on the order. A notification failure does not roll the order back.
 */
final readonly class PlaceOrderHandler
{
    private const int NUMBER_ATTEMPTS = 5;

    public function __construct(
        private TransactionInterface $transaction,
        private CheckoutCartInterface $cart,
        private CatalogStockInterface $stock,
        private DeliveryRepositoryInterface $deliveries,
        private OrderRepositoryInterface $orders,
        private PromoCodeProviderInterface $promoCodes,
        private OrderReferenceGeneratorInterface $references,
        private OrderPlacedNotifierInterface $orderPlacedNotifications,
    ) {
    }

    public function __invoke(PlaceOrderDTO $input): PlacedOrderDTO
    {
        if (!$input->personalDataConsent) {
            throw PersonalDataConsentRequiredException::create();
        }

        $contact = new CustomerContact($input->firstName, $input->lastName, $input->phone, $input->email);

        /** @var array{order: PlacedOrderDTO, comment: ?string} $placed */
        $placed = $this->transaction->run(function () use ($input, $contact): array {
            $now = new \DateTimeImmutable();

            $cartLines = $this->cart->currentLines();
            if ([] === $cartLines) {
                throw EmptyCartException::create();
            }

            $delivery = $this->deliveries->findById($input->deliveryId);
            if (null === $delivery || !$delivery->isActive()) {
                throw PickupPointUnavailableException::create();
            }

            $promo = $this->resolvePromo($input->promoCode);

            $products = $this->stock->lockForOrder(array_map(static fn ($line): int => $line->productId, $cartLines));

            $orderLines = [];
            foreach ($cartLines as $cartLine) {
                $product = $products[$cartLine->productId] ?? null;
                if (null === $product || !$product->isActive) {
                    throw null === $product
                        ? ProductUnavailableException::withId($cartLine->productId)
                        : ProductUnavailableException::withTitle($product->title);
                }

                if ($product->availableUnits < $cartLine->quantity) {
                    throw InsufficientStockException::forProduct($product->title, $cartLine->quantity, $product->availableUnits);
                }

                $orderLines[] = new OrderLine(
                    $product->id,
                    $product->title,
                    $product->slug,
                    Money::of($product->priceMinorUnits, $product->currencyCode),
                    $product->oldPriceMinorUnits,
                    $cartLine->quantity,
                );
            }

            $accessToken = $this->references->nextAccessToken();
            $order = Order::place(
                $this->uniqueNumber($now),
                hash('sha256', $accessToken),
                $input->customerId,
                $contact,
                $delivery->toPickupPoint(),
                $input->comment,
                $orderLines,
                $promo,
                $now,
            );

            foreach ($orderLines as $line) {
                $this->stock->withdraw($line->productId, $line->quantity);
            }

            $this->orders->save($order);
            $this->cart->clear();

            return [
                'order' => new PlacedOrderDTO($order->getNumber()->toString(), $accessToken),
                'comment' => $order->getComment(),
            ];
        });

        $this->orderPlacedNotifications->notify($placed['order']->orderNumber, $contact, $placed['comment']);

        return $placed['order'];
    }

    private function resolvePromo(?string $code): ?AppliedPromo
    {
        $code = trim((string) $code);
        if ('' === $code) {
            return null;
        }

        return $this->promoCodes->findActive($code) ?? throw InvalidPromoCodeException::create();
    }

    private function uniqueNumber(\DateTimeImmutable $now): OrderNumber
    {
        for ($attempt = 0; $attempt < self::NUMBER_ATTEMPTS; ++$attempt) {
            $number = $this->references->nextNumber($now);
            if (!$this->orders->existsWithNumber($number)) {
                return $number;
            }
        }

        throw new \RuntimeException('Could not generate a unique order number.');
    }
}
