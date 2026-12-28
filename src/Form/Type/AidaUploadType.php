<?php

declare(strict_types=1);

namespace App\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;

final class AidaUploadType extends AbstractType
{
    /**
     * @inheritDoc
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add(
            'file',
            FileType::class,
            [
                'label'    => false,
                'mapped'   => false,
                'required' => false,
                'attr'     => [
                    'accept'                     => '.html,.htm',
                    'data-action'                => 'change->inventory-form#uploadAidaReport',
                    'data-inventory-form-target' => 'aidaFileInput',
                ],
            ]
        );
    }// end buildForm()
}// end class
