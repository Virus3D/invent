<?php

declare(strict_types=1);

namespace App\Form\Type;

use App\Form\DataTransformer\JsonToArrayTransformer;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\FormBuilderInterface;

final class SpecificationsHiddenType extends AbstractType
{
    public function __construct(
        private readonly JsonToArrayTransformer $transformer,
    ) {
    }// end __construct()

    /**
     * @inheritDoc
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->addModelTransformer($this->transformer);
    }// end buildForm()

    public function getParent(): string
    {
        return HiddenType::class;
    }// end getParent()
}// end class
