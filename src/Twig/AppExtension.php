<?php

declare(strict_types=1);

namespace App\Twig;

use App\Enum\InventoryCategory;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;
use Twig\TwigFilter;

/**
 * Class AppExtension provides custom Twig functions for inventory categories.
 */
class AppExtension extends AbstractExtension
{
    /**
     * Get Twig functions provided by this extension.
     *
     * @return array<int, \Twig\TwigFunction>
     */
    public function getFunctions(): array
    {
        return [
            new TwigFunction('get_category_enum', [$this, 'getCategoryEnum']),
            new TwigFunction('get_all_categories', [$this, 'getAllCategories']),
        ];
    }// end getFunctions()

    /**
     * Get the InventoryCategory enum instance for a given value.
     */
    public function getCategoryEnum(string $value): ?InventoryCategory
    {
        return InventoryCategory::tryFrom($value);
    }// end getCategoryEnum()

    /**
     * Get all inventory categories.
     *
     * @return InventoryCategory[] List of all inventory category cases.
     */
    public function getAllCategories(): array
    {
        return InventoryCategory::cases();
    }// end getAllCategories()
}// end class
