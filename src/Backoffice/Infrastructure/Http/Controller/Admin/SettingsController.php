<?php

declare(strict_types=1);

namespace App\Backoffice\Infrastructure\Http\Controller\Admin;

use App\Backoffice\Infrastructure\Http\Form\Setting\ContactsSettingsType;
use App\Backoffice\Infrastructure\Http\Form\Setting\ContentSettingsType;
use App\Backoffice\Infrastructure\Http\Form\Setting\MetricsSettingsType;
use App\Backoffice\Infrastructure\Http\Form\Setting\PromoSettingsType;
use App\Setting\Application\SettingsDataFactory;
use App\Setting\Application\AdminUseCases\SettingsManager\SettingsManager;
use App\Setting\Domain\Enum\SettingSectionKey;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
#[AdminRoute(path: '/settings', name: 'settings', options: ['methods' => ['GET', 'POST']])]
#[AsController]
final class SettingsController extends AbstractController
{
    public function __construct(
        private readonly SettingsManager $settings,
        private readonly SettingsDataFactory $dataFactory,
    ) {
    }

    public function __invoke(Request $request): Response
    {
        /** @var array<string, array{FormInterface, SettingSectionKey}> $forms */
        $forms = [
            SettingSectionKey::CONTACTS->value => [$this->sectionForm(ContactsSettingsType::class, SettingSectionKey::CONTACTS), SettingSectionKey::CONTACTS],
            SettingSectionKey::CONTENT->value => [$this->sectionForm(ContentSettingsType::class, SettingSectionKey::CONTENT), SettingSectionKey::CONTENT],
            SettingSectionKey::METRICS->value => [$this->sectionForm(MetricsSettingsType::class, SettingSectionKey::METRICS), SettingSectionKey::METRICS],
            SettingSectionKey::PROMO->value => [$this->sectionForm(PromoSettingsType::class, SettingSectionKey::PROMO), SettingSectionKey::PROMO],
        ];

        foreach ($forms as $section => [$form, $key]) {
            $form->handleRequest($request);

            if (!$form->isSubmitted()) {
                continue;
            }

            if ($form->isValid()) {
                $data = $form->getData();
                if (!is_array($data)) {
                    throw new \LogicException('The settings form did not return an array.');
                }

                try {
                    $this->settings->update($this->dataFactory->fromArray($key, $data));
                } catch (\InvalidArgumentException $exception) {
                    $form->addError(new FormError($exception->getMessage()));

                    return $this->renderSettings($forms, $section);
                }

                $this->addFlash('success', 'Settings saved.');

                return $this->redirectToRoute('admin_settings', ['tab' => $section]);
            }

            return $this->renderSettings($forms, $section);
        }

        $activeTab = $request->query->getString('tab', SettingSectionKey::CONTACTS->value);
        if (!array_key_exists($activeTab, $forms)) {
            $activeTab = SettingSectionKey::CONTACTS->value;
        }

        return $this->renderSettings($forms, $activeTab);
    }

    /** @param class-string $type */
    private function sectionForm(string $type, SettingSectionKey $key): FormInterface
    {
        return $this->createForm($type, $this->settings->get($key)->toArray());
    }

    /** @param array<string, array{FormInterface, SettingSectionKey}> $forms */
    private function renderSettings(array $forms, string $activeTab): Response
    {
        return $this->render('backoffice/admin/settings.html.twig', [
            'contactsForm' => $forms[SettingSectionKey::CONTACTS->value][0]->createView(),
            'contentForm' => $forms[SettingSectionKey::CONTENT->value][0]->createView(),
            'metricsForm' => $forms[SettingSectionKey::METRICS->value][0]->createView(),
            'promoForm' => $forms[SettingSectionKey::PROMO->value][0]->createView(),
            'activeTab' => $activeTab,
        ]);
    }
}
