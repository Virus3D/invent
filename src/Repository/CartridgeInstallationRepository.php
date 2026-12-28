<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Cartridge;
use App\Entity\CartridgeInstallation;
use App\Entity\InventoryItem;
use DateTimeInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

final class CartridgeInstallationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CartridgeInstallation::class);
    }// end __construct()

    /**
     * Найти активную установку картриджа на принтере.
     */
    public function findActiveForPrinter(InventoryItem $printer): ?CartridgeInstallation
    {
        return $this->createQueryBuilder('i')
            ->where('i.printer = :printer')
            ->andWhere('i.removedAt IS NULL')
            ->setParameter('printer', $printer)
            ->orderBy('i.installedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }// end findActiveForPrinter()

    /**
     * История завершенных установок для прогнозирования.
     *
     * @return CartridgeInstallation[]
     */
    public function findCompletedHistory(
        InventoryItem $printer,
        ?Cartridge $cartridge = null,
        int $limit = 5
    ): array {
        $qb = $this->createQueryBuilder('i')
            ->where('i.printer = :printer')
            ->andWhere('i.removedAt IS NOT NULL')
            ->setParameter('printer', $printer)
            ->orderBy('i.removedAt', 'DESC')
            ->setMaxResults($limit);

        if ($cartridge) {
            $qb->andWhere('i.cartridge = :cartridge')
                ->setParameter('cartridge', $cartridge);
        }

        return $qb->getQuery()->getResult();
    }// end findCompletedHistory()

    /**
     * Статистика использования картриджа за период.
     *
     * @return array<string, int|float>
     */
    public function getUsageStats(
        Cartridge $cartridge,
        DateTimeInterface $from,
        DateTimeInterface $to
    ): array {
        $row = $this->createQueryBuilder('i')
            ->select('COUNT(i.id) AS installations_count')
            ->addSelect('COALESCE(SUM(i.printedPages), 0) AS total_pages')
            ->addSelect('AVG(i.printedPages) AS avg_pages_per_install')
            ->where('i.cartridge = :c')
            ->andWhere('i.installedAt BETWEEN :from AND :to')
            ->setParameter('c', $cartridge)
            ->setParameter('from', $from)
            ->setParameter('to', $to)
            ->getQuery()
            ->getSingleResult();

        return [
            'installations_count'   => (int) $row['installations_count'],
            'total_pages'           => (int) $row['total_pages'],
            'avg_pages_per_install' => $row['avg_pages_per_install'] !== null
                ? (float) $row['avg_pages_per_install']
                : 0.0,
        ];
    }// end getUsageStats()

    /**
     * Картриджи, установленные сейчас на принтерах (для отчета).
     *
     * @return CartridgeInstallation[]
     */
    public function findCurrentlyInstalled(): array
    {
        return $this->createQueryBuilder('i')
            ->where('i.removedAt IS NULL')
            ->join('i.printer', 'p')
            ->addSelect('p')
            ->join('i.cartridge', 'c')
            ->addSelect('c')
            ->orderBy('p.name', 'ASC')
            ->getQuery()
            ->getResult();
    }// end findCurrentlyInstalled()
}// end class
