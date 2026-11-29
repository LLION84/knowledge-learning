<?php

namespace App\Repository;

use App\Entity\CursusValidation;
use App\Entity\Theme;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Reads CursusValidation rows from the database.
 *
 * @extends ServiceEntityRepository<CursusValidation>
 */
class CursusValidationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CursusValidation::class);
    }

    /**
     * Number of cursus of this theme that the user has validated.
     */
    public function countValidatedInTheme(User $user, Theme $theme): int
    {
        // SELECT COUNT(v.id) FROM cursus_validation v JOIN cursus c ON v.cursus_id = c.id
        // WHERE v.user_id = :user AND c.theme_id = :theme
        return (int) $this->createQueryBuilder('v')
            ->select('COUNT(v.id)')
            ->join('v.cursus', 'c')
            ->where('v.user = :user')
            ->andWhere('c.theme = :theme')
            ->setParameter('user', $user)
            ->setParameter('theme', $theme)
            ->getQuery()
            ->getSingleScalarResult();
    }
}
