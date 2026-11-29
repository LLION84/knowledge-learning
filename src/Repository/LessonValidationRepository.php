<?php

namespace App\Repository;

use App\Entity\Cursus;
use App\Entity\LessonValidation;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Reads LessonValidation rows from the database.
 *
 * @extends ServiceEntityRepository<LessonValidation>
 */
class LessonValidationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LessonValidation::class);
    }

    /**
     * Number of lessons of this cursus that the user has validated.
     */
    public function countValidatedInCursus(User $user, Cursus $cursus): int
    {
        // SELECT COUNT(v.id) FROM lesson_validation v JOIN lesson l ON v.lesson_id = l.id
        // WHERE v.user_id = :user AND l.cursus_id = :cursus
        return (int) $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->join('v.lesson', 'l')
            ->where('v.user = :user')
            ->andWhere('l.cursus = :cursus')
            ->setParameter('user', $user)
            ->setParameter('cursus', $cursus)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
