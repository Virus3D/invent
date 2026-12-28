<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\BalanceHistory;
use App\Entity\InventoryItem;
use App\Enum\BalanceType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BalanceHistory>
 */
final class BalanceHistoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BalanceHistory::class);
    }// end __construct()

    /**
     * Сохранить сущность.
     */
    public function save(BalanceHistory $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }// end save()

    /**
     * Удалить сущность.
     */
    public function remove(BalanceHistory $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }// end remove()

    /**
     * Найти записи истории по предмету.
     *
     * @return BalanceHistory[]
     */
    public function findByInventoryItem(InventoryItem $inventoryItem, ?int $limit = null): array
    {
        $qb = $this->createQueryBuilder('bh')
            ->where('bh.inventoryItem = :inventoryItem')
            ->setParameter('inventoryItem', $inventoryItem)
            ->orderBy('bh.changedAt', 'DESC');

        if ($limit) {
            $qb->setMaxResults($limit);
        }

        return $qb->getQuery()->getResult();
    }// end findByInventoryItem()

    /**
     * Получить последние изменения баланса.
     *
     * @return BalanceHistory[]
     */
    public function getRecentBalanceChanges(int $limit = 10): array
    {
        return $this->createQueryBuilder('bh')
            ->leftJoin('bh.inventoryItem', 'i')
            ->addSelect('i')
            ->orderBy('bh.changedAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }// end getRecentBalanceChanges()

    /**
     * Получить статистику изменений баланса.
     *
     * @return array<string, int>
     */
    public function getBalanceChangeStats(): array
    {
        $row = $this->createQueryBuilder('bh')
            ->select('COUNT(bh.id) AS total_changes')
            ->addSelect(
                'SUM(CASE WHEN bh.previousBalanceType = :on AND bh.newBalanceType = :off THEN 1 ELSE 0 END)
                    AS to_off_balance'
            )
            ->addSelect(
                'SUM(CASE WHEN bh.previousBalanceType = :off AND bh.newBalanceType = :on THEN 1 ELSE 0 END)
                    AS to_on_balance'
            )
            ->setParameter('on',  BalanceType::ON_BALANCE)
            ->setParameter('off', BalanceType::OFF_BALANCE)
            ->getQuery()
            ->getSingleResult();

        return [
            'total_changes'  => (int) $row['total_changes'],
            'to_off_balance' => (int) $row['to_off_balance'],
            'to_on_balance'  => (int) $row['to_on_balance'],
        ];
    }// end getBalanceChangeStats()
}// end class
