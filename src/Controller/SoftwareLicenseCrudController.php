<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\SoftwareLicense;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

final class SoftwareLicenseCrudController extends AbstractCrudController
{
    /**
     * @inheritDoc
     */
    public static function getEntityFqcn(): string
    {
        return SoftwareLicense::class;
    }// end getEntityFqcn()

    /**
     * @inheritDoc
     */
    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->showEntityActionsInlined()
            ->setPaginatorPageSize(50);
    }// end configureCrud()

    /**
     * @inheritDoc
     */
    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('name')->setColumns(6)
            ->setFormTypeOption('attr.placeholder', 'placeholder.SoftwareLicense.name');
        yield TextField::new('licenseKey')->setColumns(6)
            ->setFormTypeOption('attr.placeholder', 'placeholder.SoftwareLicense.licenseKey');
        yield DateField::new('startDate')->setColumns(3);
        yield DateField::new('endDate')->setColumns(3)
            ->setHelp('help.SoftwareLicense.endDate')
            ->setTemplatePath('fields/license_end_date.html.twig');
        yield AssociationField::new('location')->setColumns(6)
            ->setFormTypeOption('attr.placeholder', 'placeholder.SoftwareLicense.location');
        ;
        yield BooleanField::new('valid');
        yield DateField::new('createdAt')->onlyOnDetail();
        yield DateField::new('updatedAt')->onlyOnDetail();
    }// end configureFields()
}// end class
