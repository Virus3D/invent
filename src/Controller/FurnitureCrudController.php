<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Furniture;
use App\Entity\MovementLog;
use App\Enum\BalanceType;
use App\Enum\FurnitureCategory;
use App\Enum\ItemStatus;
use App\Form\FurnitureImportType;
use App\Form\FurnitureMovementLogType;
use App\Service\FurnitureImportService;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminRoute;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Filters as EasyAdminFilters;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\FormField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Filter\BooleanFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\ChoiceFilter;
use EasyCorp\Bundle\EasyAdminBundle\Filter\EntityFilter;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * CRUD-контроллер для управления мебелью.
 */
final class FurnitureCrudController extends AbstractCrudController
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly AdminUrlGenerator $adminUrlGenerator,
        private readonly TranslatorInterface $translator,
        private readonly FurnitureImportService $importService,
    ) {
    }// end __construct()

    /**
     * @inheritDoc
     */
    public static function getEntityFqcn(): string
    {
        return Furniture::class;
    }// end getEntityFqcn()

    /**
     * @inheritDoc
     */
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->showEntityActionsInlined()
            ->setPaginatorPageSize(50)
            ->setDefaultSort(['category' => 'ASC', 'name' => 'ASC'])
            ->setDefaultRowAction(Action::DETAIL)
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
        yield FormField::addColumn('col-md-8')
            ->onlyOnDetail();

        yield FormField::addFieldset('form.section.basic')
            ->setIcon('bi bi-info-circle');

        yield TextField::new('name')
            ->setTemplatePath('fields/furniture_name.html.twig')
            ->setColumns(6);

        yield ChoiceField::new('category')
            ->setChoices(FurnitureCategory::cases())
            ->setTemplatePath('fields/category.html.twig')
            ->setColumns(6);

        yield ChoiceField::new('balanceType')
            ->setChoices(BalanceType::cases())
            ->hideOnIndex()
            ->setColumns(4);

        yield TextField::new('inventoryNumber')
            ->setTemplatePath('fields/inventory_number.html.twig')
            ->setColumns(4);

        yield ChoiceField::new('status')
            ->setTemplatePath('fields/status.html.twig')
            ->setChoices(ItemStatus::cases())
            ->setColumns(4);

        yield TextField::new('description')
            ->setRequired(false)
            ->hideOnIndex()
            ->setColumns(12);

        yield IntegerField::new('quantity')
            ->setHelp('form.quantity_help')
            ->setFormTypeOption('attr', ['min' => 1])
            ->setFormTypeOption('empty_data', '1')
            ->onlyWhenCreating();

        yield FormField::addFieldset('form.section.financial')
            ->setIcon('bi bi-cash-coin');

        yield NumberField::new('purchasePrice')
            ->setNumDecimals(2)
            ->setRequired(false)
            ->hideOnIndex()
            ->setColumns(6);

        yield DateField::new('purchaseDate')
            ->hideOnIndex()
            ->setColumns(6);

        yield FormField::addFieldset('form.section.location')
            ->setIcon('bi bi-geo-alt');

        yield AssociationField::new('location')
            ->setColumns(6);

        yield TextField::new('responsiblePerson')
            ->setHelp('form.responsible_person_help')
            ->hideOnIndex()
            ->setColumns(6);

        yield DateTimeField::new('createdAt')
            ->setTemplatePath('fields/time.html.twig')
            ->onlyOnDetail();

        yield DateTimeField::new('updatedAt')
            ->setTemplatePath('fields/time.html.twig')
            ->onlyOnDetail();

        yield BooleanField::new('checked');

        yield FormField::addColumn('col-md-4')
            ->onlyOnDetail();
        yield FormField::addFieldset('move.history.title')
            ->setIcon('bi bi-clock-history')
            ->onlyOnDetail();
        yield CollectionField::new('movementLogs', false)
            ->setTemplatePath('furniture/_move_history.html.twig')
            ->onlyOnDetail();

        // --- Tips (виртуальный блок) ---
        yield FormField::addFieldset()
            ->setPropertySuffix('tips')
            ->onlyOnForms();
    }// end configureFields()

    /**
     * @inheritDoc
     */
    public function configureFilters(EasyAdminFilters $filters): EasyAdminFilters
    {
        return $filters
            ->add('name')
            ->add(
                ChoiceFilter::new('category')
                    ->setChoices(FurnitureCategory::getChoices($this->translator))
                    ->canSelectMultiple(true)
            )
            ->add(
                ChoiceFilter::new('status')
                    ->setChoices(ItemStatus::getChoices($this->translator))
                    ->canSelectMultiple(true)
            )
            ->add(EntityFilter::new('location'))
            ->add(BooleanFilter::new('checked'));
    }// end configureFilters()

    /**
     * @inheritDoc
     */
    public function configureActions(Actions $actions): Actions
    {
        $resetCheck = Action::new('checkResetAll', 'actions.check.reset_all')
            ->setIcon('bi bi-arrow-counterclockwise')
            ->linkToCrudAction('checkResetAll')
            ->createAsGlobalAction();

        $importAction = Action::new('import', 'actions.import')
            ->setIcon('bi bi-file-earmark-arrow-up')
            ->linkToCrudAction('import')
            ->createAsGlobalAction();

        $downloadTemplate = Action::new('downloadTemplate', 'actions.download_template')
            ->setIcon('bi bi-download')
            ->linkToCrudAction('downloadTemplate')
            ->createAsGlobalAction();

        $moveAction = Action::new('move', 'actions.move')
            ->setIcon('fas fa-exchange-alt')
            ->linkToCrudAction('move');

        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->add(Crud::PAGE_INDEX, $resetCheck)
            ->add(Crud::PAGE_INDEX, $importAction)
            ->add(Crud::PAGE_INDEX, $downloadTemplate)
            ->add(Crud::PAGE_INDEX, $moveAction)
            ->add(Crud::PAGE_DETAIL, $moveAction);
    }// end configureActions()

    /**
     * @inheritDoc
     */
    public function persistEntity(EntityManagerInterface $entityManager, $entityInstance): void
    {
        if (!$entityInstance instanceof Furniture) {
            parent::persistEntity($entityManager, $entityInstance);

            return;
        }

        $quantity = max(1, (int) $entityInstance->getQuantity());
        $entityInstance->setQuantity(1);

        for ($i = 1; $i < $quantity; $i++) {
            $clone = clone $entityInstance;
            $entityManager->persist($clone);
        }

        parent::persistEntity($entityManager, $entityInstance);
    }// end persistEntity()

    /**
     * Сбрасывает флаг "checked" у всей мебели.
     */
    #[AdminRoute]
    public function checkResetAll(): RedirectResponse
    {
        $this->entityManager->getConnection()->executeStatement('UPDATE furniture SET checked = 0');

        $this->addFlash('success', $this->translator->trans('flash.check_reset_success', domain: 'furniture'));

        return $this->redirect(
            $this->adminUrlGenerator->setController(self::class)->setAction('index')->generateUrl()
        );
    }// end checkResetAll()

    /**
     * Импорт мебели из XLS/XLSX файла.
     */
    #[AdminRoute]
    public function import(Request $request): Response
    {
        $form = $this->createForm(FurnitureImportType::class);
        $form->handleRequest($request);

        $result = null;

        if ($form->isSubmitted() && $form->isValid()) {
            /**
             * Файл.
             *
             * @var \Symfony\Component\HttpFoundation\File\UploadedFile|null $file
             */
            $file     = $form->get('file')->getData();
            $location = $form->get('location')->getData();

            if ($file) {
                $result = $this->importService->importFromExcel($file, $location);
            }
        }

        return $this->render(
            'furniture/import.html.twig',
            [
                'form'   => $form->createView(),
                'result' => $result,
            ]
        );
    }// end import()

    /**
     * Скачивание шаблона для импорта.
     */
    #[AdminRoute]
    public function downloadTemplate(): Response
    {
        return $this->importService->generateTemplate();
    }// end downloadTemplate()

    /**
     * Кастомная страница перемещения мебели (GET – форма, POST – обработка).
     */
    #[AdminRoute]
    public function move(AdminContext $context, Request $request): Response
    {
        $furniture = $context->getEntity()->getInstance();

        if (!$furniture instanceof Furniture) {
            throw $this->createNotFoundException();
        }

        $log = new MovementLog();
        $log->setFurniture($furniture);
        $log->setFromLocation($furniture->getLocation());
        $log->setMovedBy($this->getUser()?->getUserIdentifier() ?? 'system');

        $form = $this->createForm(FurnitureMovementLogType::class, $log);
        $form->handleRequest($context->getRequest());

        if ($form->isSubmitted() && $form->isValid()) {
            // Обновляем местоположение мебели.
            $furniture->setLocation($log->getToLocation());

            $this->entityManager->persist($log);
            $this->entityManager->flush();
            $this->addFlash('success', 'Перемещение зарегистрировано.');

            $redirectUrl = $this->adminUrlGenerator
                ->setController(self::class)
                ->setAction('detail')
                ->setEntityId($furniture->getId())
                ->generateUrl();

            // Для AJAX-запроса возвращаем JSON с URL редиректа.
            if ($request->isXmlHttpRequest()) {
                return new \Symfony\Component\HttpFoundation\JsonResponse(
                    [
                        'success'     => true,
                        'redirectUrl' => $redirectUrl,
                    ]
                );
            }

            return $this->redirect($redirectUrl);
        }// end if

        return $this->render(
            'furniture/move.html.twig',
            [
                'form' => $form->createView(),
                'item' => $furniture,
            ]
        );
    }// end move()
}// end class
