<?php

declare(strict_types=1);

namespace App\Backoffice\Infrastructure\Http\Controller\Admin;

use App\Backoffice\Infrastructure\Http\Form\Delivery\DeliveryFormData;
use App\Backoffice\Infrastructure\Http\Form\Delivery\DeliveryType;
use App\Ordering\Application\Delivery\AdminUseCases\CreateDelivery\CreateDeliveryHandler;
use App\Ordering\Application\Delivery\AdminUseCases\DeleteDelivery\DeleteDeliveryHandler;
use App\Ordering\Application\Delivery\AdminUseCases\Exception\DeliveryInUseException;
use App\Ordering\Application\Delivery\AdminUseCases\Exception\DeliveryNotFoundException;
use App\Ordering\Application\Delivery\AdminUseCases\FindDelivery\FindDeliveryHandler;
use App\Ordering\Application\Delivery\AdminUseCases\ListDeliveries\ListDeliveriesHandler;
use App\Ordering\Application\Delivery\AdminUseCases\UpdateDelivery\UpdateDeliveryHandler;
use App\Ordering\Domain\Exception\OrderingDomainException;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[AdminRoute(path: '/deliveries', name: 'deliveries')]
final class DeliveryCrudController extends AbstractController
{
    #[AdminRoute('/', name: 'index', options: ['methods' => ['GET']])]
    public function index(ListDeliveriesHandler $listDeliveries): Response
    {
        return $this->render('backoffice/admin/deliveries/index.html.twig', [
            'deliveries' => $listDeliveries(),
        ]);
    }

    #[AdminRoute('/new', name: 'new', options: ['methods' => ['GET', 'POST']])]
    public function new(Request $request, CreateDeliveryHandler $createDelivery): Response
    {
        $form = $this->createForm(DeliveryType::class, new DeliveryFormData());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $createDelivery($form->getData()->toDto());
                $this->addFlash('success', 'Pickup point created.');

                return $this->redirectToRoute('admin_deliveries_index');
            } catch (OrderingDomainException|\InvalidArgumentException $exception) {
                $form->addError(new FormError($exception->getMessage()));
            }
        }

        return $this->renderForm($form, 'Create pickup point');
    }

    #[AdminRoute('/{id}/edit', name: 'edit', options: ['methods' => ['GET', 'POST']])]
    public function edit(
        int $id,
        Request $request,
        FindDeliveryHandler $findDelivery,
        UpdateDeliveryHandler $updateDelivery,
    ): Response {
        try {
            $delivery = $findDelivery($id);
        } catch (DeliveryNotFoundException) {
            throw $this->createNotFoundException();
        }

        $form = $this->createForm(DeliveryType::class, DeliveryFormData::fromView($delivery));
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $updateDelivery($id, $form->getData()->toDto());
                $this->addFlash('success', 'Pickup point updated.');

                return $this->redirectToRoute('admin_deliveries_index');
            } catch (DeliveryNotFoundException) {
                throw $this->createNotFoundException();
            } catch (OrderingDomainException|\InvalidArgumentException $exception) {
                $form->addError(new FormError($exception->getMessage()));
            }
        }

        return $this->renderForm($form, 'Edit pickup point');
    }

    #[AdminRoute('/{id}/delete', name: 'delete', options: ['methods' => ['POST']])]
    public function delete(int $id, Request $request, DeleteDeliveryHandler $deleteDelivery): Response
    {
        if (!$this->isCsrfTokenValid('delete-delivery-'.$id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        try {
            $deleteDelivery($id);
            $this->addFlash('success', 'Pickup point deleted.');
        } catch (DeliveryNotFoundException) {
            throw $this->createNotFoundException();
        } catch (DeliveryInUseException $exception) {
            $this->addFlash('danger', $exception->getMessage());
        }

        return $this->redirectToRoute('admin_deliveries_index');
    }

    private function renderForm(FormInterface $form, string $title): Response
    {
        return $this->render('backoffice/admin/deliveries/form.html.twig', [
            'form' => $form->createView(),
            'title' => $title,
        ], new Response(status: $form->isSubmitted() ? Response::HTTP_UNPROCESSABLE_ENTITY : Response::HTTP_OK));
    }
}
