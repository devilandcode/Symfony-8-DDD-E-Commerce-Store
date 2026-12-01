<?php

declare(strict_types=1);

namespace App\Backoffice\Infrastructure\Http\Controller\Admin;

use App\Backoffice\Infrastructure\Http\Form\Order\OrderDetailsFormData;
use App\Backoffice\Infrastructure\Http\Form\Order\OrderDetailsType;
use App\Backoffice\Infrastructure\Http\Form\Order\OrderItemsFormData;
use App\Backoffice\Infrastructure\Http\Form\Order\OrderItemsType;
use App\Backoffice\Infrastructure\Http\Form\Order\OrderStatusFormData;
use App\Backoffice\Infrastructure\Http\Form\Order\OrderStatusType;
use App\Catalog\Application\Product\AdminUseCases\ListProducts\ListProductsHandler;
use App\Ordering\Application\Delivery\AdminUseCases\ListDeliveries\ListDeliveriesHandler;
use App\Ordering\Application\Exception\OrderingApplicationException;
use App\Ordering\Application\Exception\OrderNotFoundException;
use App\Ordering\Application\Order\AdminUseCases\ChangeOrderStatus\ChangeOrderStatusHandler;
use App\Ordering\Application\Order\AdminUseCases\FindOrder\FindOrderHandler;
use App\Ordering\Application\Order\AdminUseCases\Input\ChangeOrderStatusDTO;
use App\Ordering\Application\Order\AdminUseCases\Input\ListOrdersDTO;
use App\Ordering\Application\Order\AdminUseCases\ListOrders\ListOrdersHandler;
use App\Ordering\Application\Order\AdminUseCases\UpdateOrderDetails\UpdateOrderDetailsHandler;
use App\Ordering\Application\Order\AdminUseCases\UpdateOrderItems\UpdateOrderItemsHandler;
use App\Ordering\Application\Output\OrderDetailsDTO;
use App\Ordering\Domain\Enum\OrderStatus;
use App\Ordering\Domain\Exception\OrderingDomainException;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/**
 * Orders are changed only through Ordering admin use cases: one form per operation (status, details, items),
 * each posted to its own action, validated by the Order aggregate and committed in its own transaction.
 */
#[IsGranted('ROLE_ADMIN')]
#[AdminRoute(path: '/orders', name: 'orders')]
final class OrderManagementController extends AbstractController
{
    private const string STATUS_FORM = 'order_status';
    private const string DETAILS_FORM = 'order_details';
    private const string ITEMS_FORM = 'order_items';

    public function __construct(
        private readonly FindOrderHandler $findOrder,
        private readonly ListDeliveriesHandler $listDeliveries,
        private readonly ListProductsHandler $listProducts,
        private readonly FormFactoryInterface $formFactory,
    ) {
    }

    #[AdminRoute('/', name: 'index', options: ['methods' => ['GET']])]
    public function index(Request $request, ListOrdersHandler $listOrders): Response
    {
        $status = OrderStatus::tryFrom($request->query->getString('status'));
        $page = max(1, $request->query->getInt('page', 1));

        return $this->render('backoffice/admin/orders/index.html.twig', [
            'ordersPage' => $listOrders(new ListOrdersDTO($page, $status)),
            'statuses' => OrderStatus::cases(),
        ]);
    }

    #[AdminRoute('/{id}', name: 'edit', options: ['methods' => ['GET'], 'requirements' => ['id' => '\d+']])]
    public function edit(int $id): Response
    {
        return $this->renderEdit($this->order($id));
    }

    #[AdminRoute('/{id}/status', name: 'status', options: ['methods' => ['POST'], 'requirements' => ['id' => '\d+']])]
    public function changeStatus(int $id, Request $request, ChangeOrderStatusHandler $changeStatus): Response
    {
        $order = $this->order($id);
        $form = $this->statusForm($order)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var OrderStatus $status */
            $status = $form->getData()->status;

            if ($this->runUseCase($form, fn () => $changeStatus(new ChangeOrderStatusDTO($id, $status)))) {
                $this->addFlash('success', sprintf('Order status changed to "%s".', $status->label()));

                return $this->redirectToRoute('admin_orders_edit', ['id' => $id]);
            }
        }

        return $this->renderEdit($order, [self::STATUS_FORM => $form]);
    }

    #[AdminRoute('/{id}/details', name: 'details', options: ['methods' => ['POST'], 'requirements' => ['id' => '\d+']])]
    public function updateDetails(int $id, Request $request, UpdateOrderDetailsHandler $updateDetails): Response
    {
        $order = $this->order($id);
        $form = $this->detailsForm($order)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var OrderDetailsFormData $data */
            $data = $form->getData();

            if ($this->runUseCase($form, fn () => $updateDetails($data->toDto($id)))) {
                $this->addFlash('success', 'Order details updated.');

                return $this->redirectToRoute('admin_orders_edit', ['id' => $id]);
            }
        }

        return $this->renderEdit($order, [self::DETAILS_FORM => $form]);
    }

    #[AdminRoute('/{id}/items', name: 'items', options: ['methods' => ['POST'], 'requirements' => ['id' => '\d+']])]
    public function updateItems(int $id, Request $request, UpdateOrderItemsHandler $updateItems): Response
    {
        $order = $this->order($id);
        $form = $this->itemsForm($order)->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var OrderItemsFormData $data */
            $data = $form->getData();

            if ($this->runUseCase($form, fn () => $updateItems($data->toDto($id)))) {
                $this->addFlash('success', 'Order items updated.');

                return $this->redirectToRoute('admin_orders_edit', ['id' => $id]);
            }
        }

        return $this->renderEdit($order, [self::ITEMS_FORM => $form]);
    }

    /** Expected business rejections become form errors; anything else is a real failure and propagates. */
    private function runUseCase(FormInterface $form, callable $useCase): bool
    {
        try {
            $useCase();

            return true;
        } catch (OrderNotFoundException) {
            throw $this->createNotFoundException();
        } catch (OrderingApplicationException|OrderingDomainException $exception) {
            $form->addError(new FormError($exception->getMessage()));

            return false;
        }
    }

    private function order(int $id): OrderDetailsDTO
    {
        try {
            return ($this->findOrder)($id);
        } catch (OrderNotFoundException) {
            throw $this->createNotFoundException();
        }
    }

    /** @param array<string, FormInterface> $submittedForms */
    private function renderEdit(OrderDetailsDTO $order, array $submittedForms = []): Response
    {
        $forms = [
            self::STATUS_FORM => $submittedForms[self::STATUS_FORM] ?? $this->statusForm($order),
            self::DETAILS_FORM => $submittedForms[self::DETAILS_FORM] ?? $this->detailsForm($order),
            self::ITEMS_FORM => $submittedForms[self::ITEMS_FORM] ?? $this->itemsForm($order),
        ];

        return $this->render('backoffice/admin/orders/edit.html.twig', [
            'order' => $order,
            'statusForm' => $forms[self::STATUS_FORM]->createView(),
            'detailsForm' => $forms[self::DETAILS_FORM]->createView(),
            'itemsForm' => $forms[self::ITEMS_FORM]->createView(),
        ], new Response(status: [] === $submittedForms ? Response::HTTP_OK : Response::HTTP_UNPROCESSABLE_ENTITY));
    }

    private function statusForm(OrderDetailsDTO $order): FormInterface
    {
        return $this->formFactory->createNamed(self::STATUS_FORM, OrderStatusType::class, new OrderStatusFormData(), [
            'action' => $this->generateUrl('admin_orders_status', ['id' => $order->id]),
            'allowed_statuses' => $order->allowedTransitions,
        ]);
    }

    private function detailsForm(OrderDetailsDTO $order): FormInterface
    {
        $pickupPoints = [];
        foreach (($this->listDeliveries)() as $delivery) {
            if ($delivery->isActive || $delivery->id === $order->deliveryId) {
                $label = sprintf('%s: %s%s', $delivery->name, $delivery->address, $delivery->isActive ? '' : ' (inactive)');
                $pickupPoints[$label] = $delivery->id;
            }
        }

        return $this->formFactory->createNamed(self::DETAILS_FORM, OrderDetailsType::class, OrderDetailsFormData::fromOrder($order), [
            'action' => $this->generateUrl('admin_orders_details', ['id' => $order->id]),
            'pickup_points' => $pickupPoints,
        ]);
    }

    private function itemsForm(OrderDetailsDTO $order): FormInterface
    {
        $products = [];
        foreach (($this->listProducts)() as $product) {
            if ($product->isActive && $product->currencyCode === $order->currencyCode) {
                $products[sprintf('%s (#%d, in stock: %d)', $product->title, $product->id, $product->balance)] = $product->id;
            }
        }

        return $this->formFactory->createNamed(self::ITEMS_FORM, OrderItemsType::class, OrderItemsFormData::fromOrder($order), [
            'action' => $this->generateUrl('admin_orders_items', ['id' => $order->id]),
            'products' => $products,
        ]);
    }
}
