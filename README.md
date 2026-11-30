# Knowledge Learning

Plateforme e-learning / e-commerce développée avec Symfony 6.4 dans le cadre du projet final
du Centre Européen de Formation (Titre Professionnel Développeur Web et Web Mobile).

La société *Knowledge*, éditrice de supports de formation, souhaite vendre ses formations en
ligne. Les clients achètent un cursus complet ou une leçon isolée, consultent les leçons
auxquelles ils ont accès, les valident une à une, et obtiennent une certification lorsque
toutes les leçons d'un thème sont validées.

---

## Sommaire

1. [Fonctionnalités](#fonctionnalités)
2. [Technologies](#technologies)
3. [Prérequis](#prérequis)
4. [Installation](#installation)
5. [Comptes de test](#comptes-de-test)
6. [Paiement Stripe en mode test](#paiement-stripe-en-mode-test)
7. [Lancer les tests](#lancer-les-tests)
8. [Architecture du projet](#architecture-du-projet)
9. [Modèle de données](#modèle-de-données)
10. [Charte graphique](#charte-graphique)

---

## Fonctionnalités

### Utilisateur

- Inscription avec envoi d'un email d'activation contenant un lien signé.
- Activation du compte via ce lien (signature et date d'expiration vérifiées).
- Connexion / déconnexion.
- Consultation du catalogue : thèmes, cursus et leçons avec leurs prix.
- Achat d'un cursus complet ou d'une leçon isolée via Stripe Checkout (mode test).
- Un compte non activé ne peut effectuer aucun achat.
- Accès aux pages des leçons achetées uniquement.
- Validation d'une leçon par un bouton.
- Validation automatique du cursus lorsque toutes ses leçons sont validées.
- Obtention automatique de la certification lorsque tous les cursus d'un thème sont validés.
- Espace personnel récapitulant les achats et les certifications obtenues.

### Administrateur

Back-office EasyAdmin accessible aux comptes `ROLE_ADMIN` sur `/admin` :

- gestion des comptes utilisateurs (rôles, activation) ;
- gestion des contenus (thèmes, cursus, leçons) ;
- consultation des achats.

---

## Technologies

| Élément | Version / outil |
|---|---|
| Langage | PHP 8.1+ |
| Framework | Symfony 6.4 LTS |
| ORM | Doctrine ORM 3 |
| Base de données | MySQL / MariaDB |
| Back-office | EasyAdmin 4 |
| Paiement | Stripe Checkout (`stripe/stripe-php` 23) |
| Emails | Symfony Mailer (Mailtrap en développement) |
| Assets | AssetMapper (sans Node.js) |
| Tests | PHPUnit 9.6 |

---

## Prérequis

- PHP 8.1 ou supérieur, avec les extensions `ctype`, `iconv`, `pdo_mysql` et `intl`
- [Composer](https://getcomposer.org/)
- MySQL ou MariaDB
- Un compte [Stripe](https://stripe.com) en mode test (clé secrète de test)
- Un compte [Mailtrap](https://mailtrap.io) ou tout autre service SMTP de test

---

## Installation

### 1. Récupérer le projet

```bash
git clone https://github.com/LLION84/knowledge-learning.git
cd knowledge-learning
```

### 2. Installer les dépendances

```bash
composer install
```

### 3. Configurer l'environnement

Créer un fichier `.env.local` à la racine du projet. Ce fichier n'est pas versionné : il
contient les identifiants propres à votre machine.

```dotenv
# Base de données
DATABASE_URL="mysql://utilisateur:mot_de_passe@127.0.0.1:3306/knowledge_learning?serverVersion=mariadb-10.4.32"

# Envoi des emails (identifiants Mailtrap)
MAILER_DSN=smtp://identifiant:mot_de_passe@sandbox.smtp.mailtrap.io:2525

# Clé secrète Stripe en mode test
STRIPE_SECRET_KEY=sk_test_votre_cle
```

### 4. Créer la base de données

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

### 5. Charger les données de démonstration

Les fixtures insèrent le catalogue bêta du brief (4 thèmes, 6 cursus, 12 leçons) ainsi que
deux comptes de test.

```bash
php bin/console doctrine:fixtures:load
```

### 6. Démarrer le serveur

```bash
symfony serve
```

Le site est accessible sur `https://127.0.0.1:8000`.

---

## Comptes de test

Ces comptes sont créés par les fixtures et sont déjà activés.

| Rôle | Email | Mot de passe |
|---|---|---|
| Administrateur | `admin@knowledge.fr` | `Admin123!` |
| Client | `client@knowledge.fr` | `Client123!` |

---

## Paiement Stripe en mode test

Les achats utilisent Stripe Checkout en environnement bac à sable : aucune somme réelle n'est
débitée. Sur la page de paiement, utiliser la carte de test fournie par Stripe :

- Numéro : `4242 4242 4242 4242`
- Date d'expiration : n'importe quelle date future
- Cryptogramme : trois chiffres au choix

Après paiement, Stripe redirige vers `/purchase/success`. L'application interroge alors Stripe
pour vérifier que la session a réellement été payée avant d'enregistrer l'achat : l'URL de
retour seule n'est jamais considérée comme une preuve de paiement.

---

## Lancer les tests

### Préparer la base de test

La base de test est distincte de la base de développement (suffixe `_test`).

```bash
php bin/console doctrine:database:create --env=test
php bin/console doctrine:schema:create --env=test
```

### Exécuter la suite

```bash
php bin/phpunit
```

### Couverture

Les tests couvrent les points demandés par le brief :

| Fichier | Vérifie |
|---|---|
| `tests/Controller/HomeControllerTest.php` | la page d'accueil répond |
| `tests/Controller/RegistrationControllerTest.php` | l'inscription crée un client non activé et envoie l'email |
| `tests/Controller/EmailVerificationTest.php` | le lien signé reçu par email active le compte |
| `tests/Controller/SecurityControllerTest.php` | la connexion d'un compte activé réussit |
| `tests/Controller/PurchaseControllerTest.php` | un visiteur et un compte non activé ne peuvent pas acheter |
| `tests/Repository/RepositoryTest.php` | les 8 composants d'accès aux données |

---

## Architecture du projet

```
src/
├── Controller/           Pages publiques et espace client
│   └── Admin/            Back-office EasyAdmin (CRUD)
├── DataFixtures/         Catalogue bêta et comptes de test
├── Entity/               Entités Doctrine
│   └── Trait/            AuditableTrait (dates et auteurs de modification)
├── Form/                 Formulaire d'inscription
├── Repository/           Composants d'accès aux données
├── Security/             EmailVerifier, authentificateur
└── Service/              StripeService, ValidationService
```

### Choix de conception

Le projet suit une approche orientée objet et sépare les responsabilités :

- **Repository** — toute requête à la base passe par un repository dédié à une entité. Les
  contrôleurs ne construisent jamais de requête eux-mêmes.
- **Service** — la logique métier est isolée hors des contrôleurs. `StripeService` est le seul
  point de contact avec l'API Stripe ; `ValidationService` porte les règles de validation des
  leçons, des cursus et d'obtention des certifications.
- **Trait** — `AuditableTrait` ajoute les dates et auteurs de création et de modification aux
  entités concernées, sans duplication de code.

### Sécurité

- Mots de passe hachés, jamais stockés en clair.
- Activation du compte par lien signé avec date d'expiration.
- Jeton CSRF sur les formulaires d'achat et de validation de leçon.
- Contrôle d'accès par rôle (`ROLE_CLIENT`, `ROLE_ADMIN`) et vérification côté serveur de la
  propriété d'une leçon avant affichage.
- Paiement confirmé auprès de Stripe, jamais depuis l'URL de retour.
- Les secrets (base de données, Stripe, SMTP) sont lus depuis `.env.local`, non versionné.

---

## Modèle de données

```
Theme  1 ─── n  Cursus  1 ─── n  Lesson
  │                │                │
  │                │                │
  │                └── n ── Purchase ── n ──┐
  │                                          │
  │                                        User
  │                                          │
  └── n ──── Certification ── n ─────────────┤
                                             │
         CursusValidation, LessonValidation ─┘
```

- **Theme** — thème de formation (Musique, Informatique, Jardinage, Cuisine).
- **Cursus** — appartient à un thème, possède un prix, achetable en entier.
- **Lesson** — appartient à un cursus, possède un prix et un contenu, achetable seule.
- **User** — compte client ou administrateur, avec un indicateur d'activation.
- **Purchase** — achat d'un cursus *ou* d'une leçon, relié à la session Stripe correspondante.
- **LessonValidation** — une leçon validée par un utilisateur.
- **CursusValidation** — un cursus validé par un utilisateur.
- **Certification** — certification obtenue par un utilisateur sur un thème.

---

## Charte graphique

Conforme au brief.

**Police** : Comic Sans MS

**Palette** :

| Couleur | Code | Usage |
|---|---|---|
| Fond | `#f1f8fc` | arrière-plan général |
| Bleu principal | `#0074c7` | boutons, liens |
| Bleu foncé | `#00497c` | titres, en-tête |
| Gris ardoise | `#384050` | texte |
| Rouge | `#cd2c2e` | accentuation : erreurs |
| Vert | `#82b864` | accentuation : succès, validation |

Les deux dernières couleurs sont réservées à l'accentuation et utilisées avec parcimonie.

Le logo et le favicon fournis dans le brief se trouvent dans `public/images/`.

---

## Auteur

Projet réalisé par **LLION84** dans le cadre de la formation Développeur Web et Web Mobile
du Centre Européen de Formation.
