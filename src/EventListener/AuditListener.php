<?php

namespace App\EventListener;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Automatically fills the audit columns (createdAt, updatedAt, createdBy, updatedBy)
 * of every entity that uses AuditableTrait, just before it is saved in the database.
 */
#[AsDoctrineListener(event: Events::prePersist)]
#[AsDoctrineListener(event: Events::preUpdate)]
class AuditListener
{
    public function __construct(private Security $security) {}

    /**
     * Called by Doctrine just before a NEW entity is inserted.
     */
    public function prePersist(PrePersistEventArgs $args): void
    {
        $entity = $args->getObject();

        if (!$this->hasAuditColumns($entity)) {
            return;
        }

        $now = new \DateTimeImmutable();
        $user = $this->currentUserEmail();

        $entity->setCreatedAt($now);
        $entity->setUpdatedAt($now);
        $entity->setCreatedBy($user);
        $entity->setUpdatedBy($user);
    }

    /**
     * Called by Doctrine just before an EXISTING entity is updated.
     */
    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();

        if (!$this->hasAuditColumns($entity)) {
            return;
        }

        $entity->setUpdatedAt(new \DateTimeImmutable());
        $entity->setUpdatedBy($this->currentUserEmail());
    }

    /**
     * An entity has audit columns if it uses AuditableTrait (so it has setCreatedAt()).
     */
    private function hasAuditColumns(object $entity): bool
    {
        return method_exists($entity, 'setCreatedAt');
    }

    /**
     * Email of the logged-in user, or null (fixtures, anonymous visitor...).
     */
    private function currentUserEmail(): ?string
    {
        return $this->security->getUser()?->getUserIdentifier();
    }
}
