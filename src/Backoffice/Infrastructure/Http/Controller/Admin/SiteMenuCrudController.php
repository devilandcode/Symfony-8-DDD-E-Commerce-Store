<?php

namespace App\Backoffice\Infrastructure\Http\Controller\Admin;

use App\Backoffice\Infrastructure\Http\Form\SiteMenu\MenuFormData;
use App\Backoffice\Infrastructure\Http\Form\SiteMenu\MenuType;
use App\Content\Application\SiteMenu\AdminUseCases\CreateMenu\CreateMenuHandler;
use App\Content\Application\SiteMenu\AdminUseCases\DeleteMenu\DeleteMenuHandler;
use App\Content\Application\SiteMenu\AdminUseCases\Exception\MenuNotFoundException;
use App\Content\Application\SiteMenu\AdminUseCases\Exception\MenuSlugAlreadyInUseException;
use App\Content\Application\SiteMenu\AdminUseCases\FindMenu\FindMenuHandler;
use App\Content\Application\SiteMenu\AdminUseCases\Input\SiteMenuDataDTO;
use App\Content\Application\SiteMenu\AdminUseCases\ListMenu\ListMenuHandler;
use App\Content\Application\SiteMenu\AdminUseCases\Output\SiteMenuViewDTO;
use App\Content\Application\SiteMenu\AdminUseCases\UpdateMenu\UpdateMenuHandler;
use App\Shared\Domain\ValueObject\Slug;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[AdminRoute(path: '/site-menus', name: 'site_menus')]
class SiteMenuCrudController extends AbstractController
{
    #[AdminRoute('/', name: 'index', options: ['methods' => ['GET']])]
    public function index(ListMenuHandler $listPages): Response
    {
        return $this->render('backoffice/admin/site_menus/index.html.twig', [
            'site_menus' => $listPages(),
        ]);
    }
    
    #[AdminRoute('/new', name: 'new', options: ['methods' => ['GET', 'POST']])]
    public function new(Request $request, CreateMenuHandler $createMenu): Response
    {
        $data = new MenuFormData();
        $form = $this->createForm(MenuType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $createMenu($this->menuDataFromForm($data));
            } catch (MenuSlugAlreadyInUseException $exception) {
                $form->get('slug')->addError(new FormError($exception->getMessage()));

                return $this->renderMenuForm($form, 'Create menu');
            } catch (\InvalidArgumentException $exception) {
                $this->addDomainError($form, $exception);

                return $this->renderMenuForm($form, 'Create menu');
            }

            $this->addFlash('success', 'Menu created.');

            return $this->redirectToRoute('admin_site_menus_index');
        }

        return $this->renderMenuForm($form, 'Create menu');
    }

    #[AdminRoute('/{id}/edit', name: 'edit', options: ['methods' => ['GET', 'POST']])]
    public function edit(
        int $id,
        Request $request,
        FindMenuHandler $findMenu,
        UpdateMenuHandler $updateMenu,
    ): Response {
        try {
            $menu = $findMenu($id);     
        } catch (MenuNotFoundException) {
            throw $this->createNotFoundException();
        }

        $data = $this->formDataFromMenu($menu);
        $form = $this->createForm(MenuType::class, $data, [
            'exclude_menu_id' => $id,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $updateMenu($id, $this->menuDataFromForm($data));
            } catch (MenuSlugAlreadyInUseException $exception) {
                $form->get('slug')->addError(new FormError($exception->getMessage()));

                return $this->renderMenuForm($form, 'Edit menu');
            } catch (\InvalidArgumentException $exception) {
                $this->addDomainError($form, $exception);

                return $this->renderMenuForm($form, 'Edit menu');
            } catch (MenuNotFoundException) {
                throw $this->createNotFoundException();
            }

            $this->addFlash('success', 'Menu updated.');

            return $this->redirectToRoute('admin_site_menus_index');
        }

        return $this->renderMenuForm($form, 'Edit menu');
    }

    #[AdminRoute('/{id}/delete', name: 'delete', options: ['methods' => ['POST']])]
    public function delete(int $id, Request $request, DeleteMenuHandler $deleteMenu): Response
    {
        if (!$this->isCsrfTokenValid('delete-site-menu-'.$id, (string) $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        try {
            $deleteMenu($id);
        } catch (MenuNotFoundException) {
            throw $this->createNotFoundException();
        }

        $this->addFlash('success', 'Menu deleted.');

        return $this->redirectToRoute('admin_site_menus_index');
    }

    private function menuDataFromForm(MenuFormData $data): SiteMenuDataDTO
    {
        return new SiteMenuDataDTO(
            trim($data->title),
            $data->parent,
            $data->hasSlug,
            new Slug($data->slug),
            $data->position,
            $data->isActive,
        );
    }

    private function addDomainError(FormInterface $form, \InvalidArgumentException $exception): void
    {
        $field = str_contains(strtolower($exception->getMessage()), 'parent') ? 'parent' : 'slug';
        $form->get($field)->addError(new FormError($exception->getMessage()));
    }

    private function renderMenuForm(FormInterface $form, string $title): Response
    {
        return $this->render('backoffice/admin/site_menus/form.html.twig', [
            'form' => $form->createView(),
            'title' => $title,
        ]);
    }

    private function formDataFromMenu(SiteMenuViewDTO $menu): MenuFormData
    {
        $data = new MenuFormData();
        $data->title = $menu->title;
        $data->slug = $menu->slug;
        $data->parent = $menu->parentId;
        $data->hasSlug = $menu->hasSlug;
        $data->position = $menu->position;
        $data->isActive = $menu->isActive;

        return $data;
    }
}
