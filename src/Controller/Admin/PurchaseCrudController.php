<?php

namespace App\Controller\Admin;

use App\Entity\Purchase;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Back-office page to view purchases (read only: a Stripe payment is never edited by hand).
 */
class PurchaseCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Purchase::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Achat')
            ->setEntityLabelInPlural('Achats')
            ->setDateTimeFormat('dd/MM/yyyy HH:mm')
            ->setDefaultSort(['createdAt' => 'DESC']);
    }

    /**
     * Read only: no "Add" and no "Edit" buttons, but a "Show" button to see the details.
     */
    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->add(Crud::PAGE_INDEX, Action::DETAIL)
            ->disable(Action::NEW, Action::EDIT);
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id');
        yield AssociationField::new('user', 'Client')
            ->formatValue(fn($value, $entity) => $entity->getUser()?->getEmail());
        yield AssociationField::new('cursus', 'Cursus')
            ->formatValue(fn($value, $entity) => $entity->getCursus()?->getName());
        yield AssociationField::new('lesson', 'Leçon')
            ->formatValue(fn($value, $entity) => $entity->getLesson()?->getTitle());
        yield MoneyField::new('amount', 'Montant')->setCurrency('EUR')->setStoredAsCents(false);
        // Stripe payment id: only on the detail page
        yield TextField::new('stripeSessionId', 'Paiement Stripe')->hideOnIndex();
        yield DateTimeField::new('createdAt', 'Date');
    }
}
