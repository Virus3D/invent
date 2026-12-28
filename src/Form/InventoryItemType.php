<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Form\FormView;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

final class InventoryItemType extends AbstractType
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }// end __construct()

    /**
     * {@inheritDoc}
     */
    public function buildView(FormView $view, FormInterface $form, array $options): void
    {
        $entity = $form->getData();

        $view->vars['attr'] += [
            'data-controller'                                  => 'inventory-form',
            'data-inventory-form-aida-url-value'               => $this->urlGenerator->generate('api_inventory_parse_aida'),
            'data-inventory-form-category-specs-url-value'     => $this->urlGenerator->generate(
                'api_category_specs',
                ['category' => '__CATEGORY__']
            ),
            'data-inventory-form-current-category-value'       => $entity?->getCategory()?->value ?? '',
            'data-inventory-form-current-specifications-value' => json_encode($entity?->getSpecifications() ?? []),
        ];
    }// end buildView()
}// end class
