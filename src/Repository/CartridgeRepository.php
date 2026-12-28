<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Cartridge;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repository class for Cartridge entity.
 *
 * @extends ServiceEntityRepository<Cartridge>
 */
final class CartridgeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Cartridge::class);
    }// end __construct()

    /**
     * @return array<string, int>
     */
    public function getDashboardStats(): array
    {
        $row = $this->createQueryBuilder('c')
            ->select('COUNT(c.id) AS totalModels')
            ->addSelect('COALESCE(SUM(c.stockQuantity), 0) AS inStock')
            ->addSelect('SUM(CASE WHEN c.stockQuantity < 2 THEN 1 ELSE 0 END) AS lowStock')
            ->getQuery()
            ->getSingleResult();

        $installed = $this->createQueryBuilder('c')
            ->select('COUNT(ci.id)')
            ->innerJoin('c.installations', 'ci')
            ->where('ci.removedAt IS NULL')
            ->getQuery()
            ->getSingleScalarResult();

        return [
            'totalModels' => (int) $row['totalModels'],
            'inStock'     => (int) $row['inStock'],
            'lowStock'    => (int) $row['lowStock'],
            'installed'   => (int) $installed,
        ];
    }// end getDashboardStats()
}// end class
