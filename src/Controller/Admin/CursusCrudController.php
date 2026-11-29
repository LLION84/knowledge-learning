<?php

namespace App\Controller\Admin;

use App\Entity\Cursus;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Back-office page to manage cursus.
 */
class CursusCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Cursus::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Cursus')
            ->setEntityLabelInPlural('Cursus')
            ->setDateTimeFormat('dd/MM/yyyy HH:mm');
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        yield TextField::new('name', 'Nom');
        // Price stored in euros (not in cents) in the database
        yield MoneyField::new('price', 'Prix')->setCurrency('EUR')->setStoredAsCents(false);
        // Drop-down list of themes, showing their name
        yield AssociationField::new('theme', 'Thème')
            ->setFormTypeOption('choice_label', 'name')
            ->formatValue(fn($value, $entity) => $entity->getTheme()?->getName());

        // Audit columns (filled by AuditListener)
        yield DateTimeField::new('createdAt', 'Créé le')->hideOnForm();
        yield TextField::new('createdBy', 'Créé par')->hideOnForm();
        yield DateTimeField::new('updatedAt', 'Modifié le')->hideOnForm();
        yield TextField::new('updatedBy', 'Modifié par')->hideOnForm();
    }
}
