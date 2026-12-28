<?php

declare(strict_types=1);

namespace App\Form;

use App\Enum\FurnitureCategory;
use App\Enum\ItemStatus;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class FurnitureFilterType extends AbstractType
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
                    'label'    => 'entities.App\Entity\Furniture.properties.name',
                    'attr'     => [
                        'placeholder' => 'entities.App\Entity\Furniture.helpers.name',
                        'class'       => 'form-control',
                    ],
                ]
            )
            ->add(
                'category',
                EnumType::class,
                [
                    'label'       => 'entities.App\Entity\Furniture.properties.category',
                    'class'       => FurnitureCategory::class,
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
                    'label'       => 'entities.App\Entity\Furniture.properties.status',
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
