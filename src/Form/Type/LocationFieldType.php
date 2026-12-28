<?php

declare(strict_types=1);

namespace App\Form\Type;

use App\Controller\LocationCrudController;
use App\Entity\Location;
use App\Repository\LocationRepository;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class LocationFieldType extends AbstractType
{
    public function __construct(
        private readonly AdminUrlGenerator $adminUrlGenerator,
    ) {
    }// end __construct()

    /**
     * {@inheritDoc}
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(
            [
                'class'         => Location::class,
                'choice_label'  => static fn (Location $l) => $l->getName() . ' (' . $l->getRoomNumber() . ')',
                'query_builder' => static fn (LocationRepository $er) => $er->createQueryBuilder('l')
                    ->orderBy('l.roomNumber', 'ASC')
                    ->addOrderBy('l.name', 'ASC'),
                'attr'          => [
                    'data-ea-widget'                    => 'ea-autocomplete',
                    'data-ea-autocomplete-endpoint-url' => $this->adminUrlGenerator
                        ->setController(LocationCrudController::class)
                        ->setAction('autocomplete')
                        ->generateUrl(),
                ],
                'autocomplete'  => true,
            ]
        );
    }// end configureOptions()

    /**
     * {@inheritDoc}
     */
    public function getParent(): string
    {
        return EntityType::class;
    }// end getParent()
}// end class
