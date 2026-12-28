<?php

declare(strict_types=1);

namespace App\Enum;

use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

enum MaterialConsumptionTargetType: string implements TranslatableInterface
{
    case LOCATION       = 'location';
    case INVENTORY_ITEM = 'inventory_item';

    /**
     * {@inheritDoc}
     */
    public function trans(TranslatorInterface $translator, ?string $locale = null): string
    {
        return $translator->trans(
            "material_consumption.target_type.{$this->value}",
            domain: 'material',
            locale: $locale
        );
    }// end trans()
}// end enum
