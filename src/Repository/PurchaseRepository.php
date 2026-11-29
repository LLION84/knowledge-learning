<?php

namespace App\Repository;

use App\Entity\Lesson;
use App\Entity\Purchase;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Reads Purchase rows from the database.
 *
 * @extends ServiceEntityRepository<Purchase>
 */
class PurchaseRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Purchase::class);
    }

    /**
     * True if the user bought this lesson, or the whole cursus that contains it.
     */
    public function hasAccessToLesson(User $user, Lesson $lesson): bool
    {
        // SELECT COUNT(p.id) FROM purchase p
        // WHERE p.user_id = :user AND (p.lesson_id = :lesson OR p.cursus_id = :cursus)
        $count = $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.user = :user')
            ->andWhere('p.lesson = :lesson OR p.cursus = :cursus')
            ->setParameter('user', $user)
            ->setParameter('lesson', $lesson)
            ->setParameter('cursus', $lesson->getCursus())
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }
}
