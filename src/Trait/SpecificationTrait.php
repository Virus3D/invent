<?php

declare(strict_types=1);

namespace App\Trait;

use App\Enum\InventoryCategory;
use Symfony\Contracts\Translation\TranslatorInterface;

trait SpecificationTrait
{
    /**
     * Получает переведенные метки для спецификаций.
     *
     * @return array<string, string>
     */
    private function getSpecificationLabels(InventoryCategory $category, TranslatorInterface $translator): array
    {
        $labels = [];
        $specKeys = $category->getAllowedSpecifications();

        foreach ($specKeys as $specKey) {
            $labels[$specKey] = $translator->trans("inventory_item.spec_labels.{$specKey}", domain: 'messages');
        }

        return $labels;
    }// end getSpecificationLabels()
}// end trait
