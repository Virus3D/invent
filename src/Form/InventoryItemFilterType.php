<?php

declare(strict_types=1);

namespace App\Form;

use App\Enum\InventoryCategory;
use App\Enum\ItemStatus;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class InventoryItemFilterType extends AbstractType
{
    /**
     * {@inheritDoc}
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add(
                'name',
                TextType::class,
                [
                    'required' => false,
                    'label'    => 'entities.App\Entity\InventoryItem.properties.name',
                    'attr'     => [
                        'placeholder' => 'entities.App\Entity\InventoryItem.helpers.name',
                        'class'       => 'form-control',
                    ],
                ]
            )
            ->add(
                'category',
                EnumType::class,
                [
                    'label'       => 'entities.App\Entity\InventoryItem.properties.category',
                    'class'       => InventoryCategory::class,
                    'required'    => false,
                    'placeholder' => 'helpers.all_categories',
                    'attr'        => [
                        'class'          => 'form-select',
                        'data-specs-url' => $options['specs_url'] ?? null,
                    ],
                ]
            )
            ->add(
                'status',
                EnumType::class,
                [
                    'label'       => 'entities.App\Entity\InventoryItem.properties.status',
                    'class'       => ItemStatus::class,
                    'required'    => false,
                    'placeholder' => 'helpers.all_statuses',
                    'attr'        => ['class' => 'form-select'],
                ]
            );
    }// end buildForm()

    /**
     * {@inheritDoc}
     */
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(
            [
                'method'             => 'GET',
                'csrf_protection'    => false,
                'allow_extra_fields' => true,
                'translation_domain' => 'admin',
            ]
        );
    }// end configureOptions()
}// end class
