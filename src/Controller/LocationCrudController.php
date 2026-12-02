<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Location;
use App\Form\InventoryItemFilterType;
use App\Repository\FurnitureRepository;
use App\Repository\InventoryItemRepository;
use Doctrine\ORM\QueryBuilder;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FieldCollection;
use EasyCorp\Bundle\EasyAdminBundle\Collection\FilterCollection;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters;
use EasyCorp\Bundle\EasyAdminBundle\Config\KeyValueStore;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Dto\BatchActionDto;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\SearchDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class LocationCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly InventoryItemRepository $inventoryItemRepository,
        private readonly FurnitureRepository $furnitureRepository,
        private readonly AdminUrlGenerator $adminUrlGenerator,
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
            ->overrideTemplate('crud/edit', 'location/edit.html.twig')
            ->overrideTemplate('crud/detail', 'location/detail.html.twig')
            ->overrideTemplate('crud/new', 'location/new.html.twig')
            ->setPageTitle('detail', fn (Location $l) => sprintf('%s (каб. %s)', $l->getName(), $l->getRoomNumber()))
            ->setPageTitle('edit', fn (Location $l) => sprintf('Редактирование: %s', $l->getName()))
            ->showEntityActionsInlined()
            ->setPaginatorPageSize(50)
            ->setDefaultRowAction(Action::DETAIL);
    }// end configureCrud()

    /**
     * @inheritDoc
     */
    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name')->setSortable(false)->setColumns(8);
        yield TextField::new('roomNumber')->setSortable(false)->setColumns(4);
        yield TextField::new('description')->hideOnIndex()->setColumns(12);

        // Вычисляемые поля (только на index).
        if (Crud::PAGE_INDEX === $pageName) {
            yield IntegerField::new('inventoryItemsCount')
                ->setTemplatePath('fields/count.html.twig')
                ->setSortable(false);
            yield IntegerField::new('furnituresCount')
                ->setTemplatePath('fields/count.html.twig')
                ->setSortable(false);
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
        $printAction = Action::new('printCard', 'Печать', 'bi bi-printer')
            ->linkToCrudAction('printCard')
            ->setHtmlAttributes(['target' => '_blank']);

        $exportExcelAction = Action::new('exportExcel', 'Выгрузить в Excel', 'bi bi-file-earmark-excel')
            ->linkToCrudAction('exportExcel');

        return parent::configureActions($actions)
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_DETAIL, $printAction)
            ->add(Crud::PAGE_DETAIL, $exportExcelAction);
    }// end configureActions()

    /**
     * @inheritDoc
     */
    public function createIndexQueryBuilder(
        SearchDto $searchDto,
        EntityDto $entityDto,
        FieldCollection $fields,
        FilterCollection $filters
    ): QueryBuilder {
        $qb = parent::createIndexQueryBuilder($searchDto, $entityDto, $fields, $filters);
        $qb->orderBy('entity.roomNumber', 'ASC');

        return $qb;
    }// end createIndexQueryBuilder()

    /**
     * @inheritDoc
     *
     * Добавляем вычисляемое поле inventoryItemsCount и furnituresCount в результаты index.
     */
    public function index(AdminContext $context): KeyValueStore|Response
    {
        $response = parent::index($context);

        if ($response instanceof KeyValueStore) {
            $entities = $response->get('entities');

            foreach ($entities as $entity) {
                /**
                 * Location.
                 *
                 * @var Location $location
                 */
                $location = $entity->getInstance();
                // Получаем коллекцию полей, обработанных EasyAdmin.
                $fields = $entity->getFields();

                foreach ($fields as $field) {
                    $prop = $field->getProperty();

                    if ('inventoryItemsCount' === $prop) {
                        $count = 0;

                        foreach ($location->getInventoryItems() as $item) {
                            if ($item->isChecked()) {
                                ++$count;
                            }
                        }

                        $field->setValue($location->getInventoryItems()->count() . " ($count)");
                    }

                    if ('furnituresCount' === $prop) {
                        $count = 0;

                        foreach ($location->getFurnitures() as $furniture) {
                            if ($furniture->isChecked()) {
                                ++$count;
                            }
                        }

                        $field->setValue($location->getFurnitures()->count() . " ($count)");
                    }
                }// end foreach
            }// end foreach
        }// end if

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
     * @inheritDoc
     *
     * Переопределяем стандартное пакетное удаление, чтобы перед удалением
     * перенести все связанные InventoryItems в «без локации».
     */
    public function batchDelete(AdminContext $context, BatchActionDto $batchActionDto): Response
    {
        // Проверка CSRF выполняется в родительском методе, но для кастомного действия мы вызываем его после переноса.
        // Для единообразия полностью скопируем логику из родителя, добавив перенос.
        $entityFqcn = $batchActionDto->getEntityFqcn();
        $entityManager = $this->container->get('doctrine')->getManagerForClass($entityFqcn);
        $repository = $entityManager->getRepository($entityFqcn);

        foreach ($batchActionDto->getEntityIds() as $entityId) {
            /**
             * Location.
             *
             * @var Location|null $location
             */
            $location = $repository->find($entityId);

            if (null === $location) {
                continue;
            }

            // Переносим инвентарные объекты в "без локации".
            foreach ($location->getInventoryItems() as $item) {
                $item->setLocation(null);
                $this->inventoryItemRepository->save($item, false);
            }

            // Удаляем локацию (flush будет в конце).
            $this->deleteEntity($entityManager, $location);
        }// end foreach

        $entityManager->flush();

        return $this->redirect(
            $this->adminUrlGenerator->setController(self::class)->setAction('index')->generateUrl()
        );
    }// end batchDelete()

    /**
     * Печать карточки местоположения.
     */
    #[AdminRoute]
    public function printCard(AdminContext $context): Response
    {
        $location = $context->getEntity()->getInstance();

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

    /**
     * Выгрузка карточки местоположения в Excel.
     */
    #[AdminRoute]
    public function exportExcel(AdminContext $context): StreamedResponse
    {
        $location = $context->getEntity()->getInstance();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Карточка локации');

        // Подставьте актуальные геттеры вашей сущности Location.
        $rows = [
            [
                'Поле',
                'Значение',
            ],
            [
                'ID',
                $location->getId(),
            ],
            [
                'Название',
                (string) $location,
            ],
        ];

        $sheet->fromArray($rows, null, 'A1');

        foreach (range('A', 'B') as $column) {
            $sheet->getColumnDimension($column)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $fileName = sprintf('location_%d.xlsx', $location->getId());

        return new StreamedResponse(
            static function () use ($writer): void {
                $writer->save('php://output');
            },
            Response::HTTP_OK,
            [
                'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => sprintf('attachment; filename="%s"', $fileName),
                'Cache-Control'       => 'max-age=0',
            ]
        );
    }// end exportExcel()
}// end class
