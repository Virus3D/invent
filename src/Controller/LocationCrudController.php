<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Location;
use App\Repository\FurnitureRepository;
use App\Repository\InventoryItemRepository;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class LocationCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly InventoryItemRepository $inventoryItemRepository,
        private readonly FurnitureRepository $furnitureRepository,
        private readonly CsrfTokenManagerInterface $csrfTokenManager,
    ) {
    }// end __construct()

    /**
     * @inheritDoc
     */
    public static function getEntityFqcn(): string
    {
        return Location::class;
    }// end getEntityFqcn()

    /**
     * @inheritDoc
     */
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->overrideTemplate('crud/detail', 'location/detail.html.twig')
            ->setPageTitle('detail', fn (Location $l) => sprintf('%s (каб. %s)', $l->getName(), $l->getRoomNumber()))
            ->setPageTitle('edit', fn (Location $l) => sprintf('Редактирование: %s', $l->getName()))
            ->showEntityActionsInlined()
            ->setPaginatorPageSize(50)
            ->setDefaultRowAction(Action::DETAIL)
            ->setDefaultSort(['roomNumber' => 'ASC'])
            ->setFormThemes(
                [
                    'admin/form_theme.html.twig',
                    '@EasyAdmin/crud/form_theme.html.twig',
                ]
            );
    }// end configureCrud()

    /**
     * @inheritDoc
     */
    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name')->setSortable(false)->setColumns(8);
        yield TextField::new('roomNumber')->setSortable(false)->setColumns(4);
        yield TextField::new('description')->hideOnIndex()->setColumns(12);

        // --- Tips (виртуальный блок) ---
        yield FormField::addFieldset()
            ->setPropertySuffix('tips')
            ->onlyOnForms();

        // Вычисляемые поля (только на index).
        if (Crud::PAGE_INDEX === $pageName) {
            yield TextField::new('inventoryItemsCount')
                ->setTemplatePath('fields/count.html.twig')
                ->setSortable(false)
                ->setVirtual(true);
            yield TextField::new('furnituresCount')
                ->setTemplatePath('fields/count.html.twig')
                ->setSortable(false)
                ->setVirtual(true);
        }
    }// end configureFields()

    /**
     * @inheritDoc
     */
    public function configureFilters(Filters $filters): Filters
    {
        return $filters
            ->add('name')
            ->add('roomNumber');
    }// end configureFilters()

    /**
     * @inheritDoc
     */
    public function configureActions(Actions $actions): Actions
    {
        $printAction = Action::new('printCard', null, 'bi bi-printer')
            ->linkToCrudAction('printCard')
            ->setHtmlAttributes(['target' => '_blank']);

        return parent::configureActions($actions)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_DETAIL, $printAction);
    }// end configureActions()

    /**
     * @inheritDoc
     *
     * Расширенный index: добавляет кол-во объектов и мебели.
     */
    public function index(AdminContext $context): KeyValueStore|Response
    {
        $response = parent::index($context);

        if (!$response instanceof KeyValueStore) {
            return $response;
        }

        $entityDtos = $response->get('entities');
        $locationIds = [];

        foreach ($entityDtos as $entityDto) {
            $id = $entityDto->getInstance()->getId();

            if ($id !== null) {
                $locationIds[] = $id;
            }
        }

        if ($locationIds === []) {
            return $response;
        }

        $itemCounts      = $this->inventoryItemRepository->getCountsByLocationIds($locationIds);
        $furnitureCounts = $this->furnitureRepository->getCountsByLocationIds($locationIds);

        foreach ($entityDtos as $entityDto) {
            $location = $entityDto->getInstance();
            $id = $location->getId();

            $items = $itemCounts[$id] ?? [
                'total'   => 0,
                'checked' => 0,
            ];
            $furn  = $furnitureCounts[$id] ?? [
                'total'   => 0,
                'checked' => 0,
            ];

            foreach ($entityDto->getFields() as $field) {
                if ('inventoryItemsCount' === $field->getProperty()) {
                    $field->setValue($items['total'] . " ({$items['checked']})");
                }

                if ('furnituresCount' === $field->getProperty()) {
                    $field->setValue($furn['total'] . " ({$furn['checked']})");
                }
            }
        }// end foreach

        return $response;
    }// end index()

    /**
     * @inheritDoc
     *
     * Расширенный detail: добавляет форму фильтрации инвентарных объектов
     * и отфильтрованный список для отображения в шаблоне.
     */
    public function detail(AdminContext $context): KeyValueStore|Response
    {
        /**
         * Location.
         *
         * @var Location $location
         */
        $location = $context->getEntity()->getInstance();

        if (!$location instanceof Location) {
            throw $this->createNotFoundException();
        }

        // Генерируем CSRF-токен, совместимый с EasyAdmin BooleanField.
        $csrfToken = $this->csrfTokenManager->getToken('ea-toggle')->getValue();

        // Получаем стандартный ответ от EasyAdmin (поля, действия и т.д.).
        $response = parent::detail($context);

        if ($response instanceof KeyValueStore) {
            // Добавляем переменные для шаблона.
            $response->set('booleanToggleCsrfToken', $csrfToken);
        }

        return $response;
    }// end detail()

    /**
     * Печать карточки местоположения.
     */
    #[AdminRoute]
    public function printCard(AdminContext $context): Response
    {
        $location = $context->getEntity()->getInstance();

        if (!$location instanceof Location) {
            throw $this->createNotFoundException();
        }

        $groupedFurniture = [];

        foreach ($location->getFurnitures() as $item) {
            $name = $item->getName();
            $inventoryNumber = (string) ($item->getInventoryNumber() ?? '—');
            $status = $item->getStatus()?->value ?? '—';
            $category = (string) ($item->getCategory()?->value ?? '—');
            $quantity = 1;

            $groupKey = implode('|', [$name, $inventoryNumber, $status, $category]);

            if (!isset($groupedFurniture[$groupKey])) {
                $groupedFurniture[$groupKey] = [
                    'name'            => $name,
                    'inventoryNumber' => $inventoryNumber,
                    'status'          => $status,
                    'category'        => $item->getCategory(),
                    'isOnBalance'     => $item->isOnBalance(),
                    'quantity'        => 0,
                ];
            }

            $groupedFurniture[$groupKey]['quantity'] += $quantity;
        }// end foreach

        return $this->render(
            'location/print.html.twig',
            [
                'location'         => $location,
                'groupedFurniture' => array_values($groupedFurniture),
            ]
        );
    }// end printCard()
}// end class
