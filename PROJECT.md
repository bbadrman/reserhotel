# SÉJOUR — Plateforme de Réservation de Prestige

## Description générale

**Séjour** est une application web de réservation de propriétés développée avec **Symfony 8** et **PHP 8.4**.
Elle met en relation des **propriétaires** qui publient des annonces de logements avec des **voyageurs** qui
recherchent et réservent ces propriétés. Le projet inclut une interface publique moderne en thème noir/or et
un espace d'administration complet.

---

## Stack technique

| Composant         | Technologie                          |
|-------------------|--------------------------------------|
| Framework         | Symfony 8.0                          |
| Langage           | PHP 8.4                              |
| ORM               | Doctrine ORM 3 (attributs PHP 8)     |
| Base de données   | MySQL (via DDEV)                     |
| Environnement     | DDEV (Docker)                        |
| Templates         | Twig                                 |
| Sécurité          | Symfony Security (form_login)        |
| Fixtures          | DoctrineFixturesBundle + FakerPHP    |
| Slugs             | cocur/slugify                        |
| Design            | CSS custom (Cormorant + Outfit), 3D  |
| URL               | https://reserhotel.ddev.site         |

---

## Architecture du projet

```
src/
├── Controller/
│   ├── AccountController.php          # Auth utilisateur (login, register, profil, MDP)
│   ├── AdController.php               # CRUD annonces (public)
│   ├── BookingController.php          # Réservations + commentaires
│   ├── HomeController.php             # Page d'accueil
│   ├── UserController.php             # Profil public d'un hôte
│   ├── AdminAccountController.php     # Login/logout admin
│   ├── AdminAdController.php          # CRUD annonces (admin)
│   ├── AdminBookingController.php     # CRUD réservations (admin)
│   ├── AdminCommentController.php     # CRUD commentaires (admin)
│   ├── AdminDashboardController.php   # Tableau de bord admin
│   └── AdminUserController.php        # CRUD utilisateurs (admin)
│
├── Entity/
│   ├── User.php       # Utilisateur (hôte ou voyageur)
│   ├── Ad.php         # Annonce de propriété
│   ├── Booking.php    # Réservation
│   ├── Comment.php    # Avis/commentaire sur une annonce
│   ├── Image.php      # Image liée à une annonce
│   └── Role.php       # Rôle personnalisé (ROLE_ADMIN)
│
├── Repository/        # Requêtes Doctrine custom
├── Form/              # FormTypes Symfony
├── Service/
│   ├── StatsService.php       # Statistiques admin (comptes, moyennes)
│   └── PaginationService.php  # Pagination générique pour l'admin
└── DataFixtures/
    └── AppFixtures.php        # Données de test (Faker)
```

---

## Entités et base de données

### User
Représente un utilisateur (hôte ou voyageur).

| Champ            | Type     | Description                           |
|------------------|----------|---------------------------------------|
| id               | int      | Clé primaire                          |
| firstName        | string   | Prénom                                |
| lastName         | string   | Nom de famille                        |
| email            | string   | Email unique (identifiant de connexion)|
| hash             | string   | Mot de passe hashé (bcrypt)           |
| picture          | string   | URL de l'avatar                       |
| introduction     | string   | Courte présentation (min 10 car.)     |
| description      | text     | Description longue (min 100 car.)     |
| slug             | string   | Identifiant URL (généré auto)         |
| userRoles        | ManyToMany → Role | Rôles supplémentaires        |
| ads              | OneToMany → Ad | Annonces publiées             |
| bookings         | OneToMany → Booking | Réservations effectuées    |
| comments         | OneToMany → Comment | Commentaires écrits        |

**Lifecycle :** `initialSlug()` appelé sur `PrePersist` / `PreUpdate` pour générer le slug.

---

### Ad (Annonce)
Représente une propriété à louer.

| Champ        | Type     | Description                                  |
|--------------|----------|----------------------------------------------|
| id           | int      | Clé primaire                                 |
| title        | string   | Titre (min 10, max 255 car., unique)          |
| slug         | string   | Identifiant URL (généré auto depuis le titre) |
| price        | float    | Prix par nuit en Dhs                         |
| introduction | text     | Résumé court (min 20 car.)                   |
| content      | text     | Description complète (min 100 car.)          |
| coverImage   | string   | URL de l'image principale                    |
| rooms        | int      | Nombre de chambres                           |
| author       | ManyToOne → User | Propriétaire de l'annonce        |
| images       | OneToMany → Image | Galerie photos                  |
| bookings     | OneToMany → Booking | Réservations associées        |
| comments     | OneToMany → Comment | Avis des voyageurs            |

**Méthodes métier :**
- `getAvgRatings()` — moyenne des notes
- `getNotAvailableDays()` — jours déjà réservés (pour éviter les conflits)
- `getCommentFromAuthor(User)` — récupère l'avis d'un voyageur spécifique

---

### Booking (Réservation)

| Champ     | Type       | Description                        |
|-----------|------------|------------------------------------|
| id        | int        | Clé primaire                       |
| booker    | ManyToOne → User | Voyageur qui réserve         |
| ad        | ManyToOne → Ad | Propriété réservée             |
| startDate | datetime   | Date d'arrivée                     |
| endDate   | datetime   | Date de départ                     |
| createdAt | datetime   | Date de création (auto)            |
| amount    | float      | Montant total calculé auto         |
| comment   | text       | Commentaire libre du voyageur      |

**Lifecycle :** `perPersist()` calcule `createdAt` et `amount = prix × durée`.

**Méthodes métier :**
- `getDuration()` — nombre de jours entre arrivée et départ
- `getDays()` — tableau des jours de la réservation
- `isBookableDates()` — vérifie qu'aucune date n'est déjà prise

---

### Comment (Avis)

| Champ     | Type           | Description                    |
|-----------|----------------|--------------------------------|
| id        | int            | Clé primaire                   |
| content   | text           | Contenu de l'avis              |
| rating    | int            | Note de 1 à 5                  |
| createdAt | datetime       | Date de création (auto)        |
| author    | ManyToOne → User | Auteur de l'avis             |
| ad        | ManyToOne → Ad | Annonce commentée              |

---

### Image

| Champ   | Type           | Description              |
|---------|----------------|--------------------------|
| id      | int            | Clé primaire             |
| url     | string         | URL de l'image (validée) |
| caption | string         | Légende (min 10 car.)    |
| ad      | ManyToOne → Ad | Annonce parente          |

---

### Role

| Champ | Type                   | Description                 |
|-------|------------------------|-----------------------------|
| id    | int                    | Clé primaire                |
| title | string                 | Ex : `ROLE_ADMIN`           |
| users | ManyToMany → User      | Utilisateurs avec ce rôle   |

---

## Pages publiques

### `/` — Accueil
**Controller :** `HomeController::index`
**Template :** `home.html.twig`

Affiche :
- Hero 3D avec carte flottante animée et statistiques (propriétés, hôtes, satisfaction)
- Section **"Nos propriétés stars"** : top 4 annonces sélectionnées via `findBestAds(4)`
- Section **"Nos hôtes d'exception"** : top 2 hôtes via `findBestUsers(2)`
- Section CTA (Call to Action) pour inciter à l'inscription (uniquement si non connecté)

---

### `/ads` — Liste des annonces
**Controller :** `AdController::index`
**Template :** `ad/index.html.twig`

Affiche toutes les annonces sous forme de grille 3D responsive.
Chaque carte affiche : image, titre, introduction, prix, nombre de chambres, note moyenne.

---

### `/ads/{slug}` — Détail d'une annonce
**Controller :** `AdController::show`
**Template :** `ad/show.html.twig`

Affiche :
- Hero plein écran avec image de couverture en parallaxe
- Description complète de la propriété
- Galerie photos (grid responsive)
- Récapitulatif des avis avec note moyenne
- **Sidebar sticky** : prix/nuit, bouton de réservation, widget profil de l'hôte
- Si propriétaire : boutons Modifier et Supprimer

Accès réservé pour la réservation : `ROLE_USER` requis.

---

### `/ads/{slug}/book` — Réserver une annonce
**Controller :** `BookingController::book`
**Template :** `booking/book.html.twig`
**Accès :** `ROLE_USER` requis

Affiche un formulaire de réservation (`BookingType`) avec :
- Sélection des dates (via `FrenchToDateTimeTransformer` pour le format `dd/mm/yyyy`)
- Commentaire optionnel
- Validation que les dates ne chevauchent pas une réservation existante (`isBookableDates()`)
- Calcul automatique du montant au moment de la persistance

---

### `/booking/{id}` — Confirmation de réservation
**Controller :** `BookingController::show`
**Template :** `booking/show.html.twig`

Affiche le détail d'une réservation confirmée.
Permet aussi de **laisser un commentaire/avis** sur la propriété via `CommentType`.

---

### `/user/{slug}` — Profil public d'un hôte
**Controller :** `UserController::index`
**Template :** `user/index.html.twig`

Affiche :
- Photo, nom, introduction et description de l'hôte
- Statistiques (nombre d'annonces, réservations)
- Toutes ses annonces listées

---

## Pages compte utilisateur

### `/login` — Connexion
**Controller :** `AccountController::login`
**Template :** `account/login.html.twig`

Formulaire de connexion intercepté par le firewall Symfony (`form_login`).
Identifiant : adresse email. Redirige vers `/` après connexion.

---

### `/logout` — Déconnexion
**Controller :** `AccountController::logout`
Intercepté par le firewall Symfony. Redirige vers `/`.

---

### `/register` — Inscription
**Controller :** `AccountController::register`
**Template :** `account/registration.html.twig`

Formulaire `RegistrationType` avec : prénom, nom, email, mot de passe, confirmation, photo, introduction, description.
Le mot de passe est hashé via `UserPasswordHasherInterface` avant persistance.

---

### `/account` — Mon compte
**Controller :** `AccountController::myAccount`
**Template :** `user/index.html.twig`
**Accès :** `ROLE_USER` requis

Affiche le profil de l'utilisateur connecté.

---

### `/account/profile` — Modifier mon profil
**Controller :** `AccountController::profile`
**Template :** `account/profile.html.twig`
**Accès :** `ROLE_USER` requis

Formulaire `AccountType` pour modifier prénom, nom, photo, introduction, description.

---

### `/account/password-update` — Modifier le mot de passe
**Controller :** `AccountController::updatePassword`
**Template :** `account/password.html.twig`
**Accès :** `ROLE_USER` requis

Formulaire `PasswordUpdateType` avec :
- Ancien mot de passe (vérifié via `isPasswordValid()`)
- Nouveau mot de passe
- Confirmation

---

### `/account/bookings` — Mes réservations
**Controller :** `AccountController::bookings`
**Template :** `account/bookings.html.twig`
**Accès :** `ROLE_USER` requis

Liste des réservations de l'utilisateur connecté.

---

### `/ads/new` — Créer une annonce
**Controller :** `AdController::create`
**Template :** `ad/new.html.twig`
**Accès :** `ROLE_USER` requis

Formulaire `AdType` avec gestion d'une collection d'images (`ImageType` via `CollectionType`).
L'auteur est automatiquement l'utilisateur connecté.

---

### `/ads/{slug}/edit` — Modifier une annonce
**Controller :** `AdController::edite`
**Template :** `ad/edit.html.twig`
**Accès :** `ROLE_USER` + propriétaire de l'annonce (vérifié via `#[IsGranted]` avec expression)

---

### `/ads/{slug}/delete` — Supprimer une annonce
**Controller :** `AdController::delete`
**Accès :** `ROLE_USER` + propriétaire de l'annonce

---

## Pages administration

Accès global : `ROLE_ADMIN` (via `access_control` dans `security.yaml`).

### `/admin` — Tableau de bord
**Controller :** `AdminDashboardController::index`
**Template :** `admin/dashboard/index.html.twig`

Statistiques globales via `StatsService` :
- Nombre total d'utilisateurs, annonces, réservations, commentaires
- Top 5 meilleures annonces (par note moyenne)
- Top 5 pires annonces (pour modération)

---

### `/admin/ads/{page}` — Gestion des annonces
**Controller :** `AdminAdController::index`
Tableau paginé de toutes les annonces via `PaginationService`.

### `/admin/ads/{id}/edit` — Modifier une annonce (admin)
**Controller :** `AdminAdController::edit`

### `/admin/ads/{id}/delete` — Supprimer une annonce (admin)
**Controller :** `AdminAdController::delete`
Vérifie l'absence de réservations avant suppression.

---

### `/admin/bookings/{page}` — Gestion des réservations
**Controller :** `AdminBookingController::index`
Tableau paginé de toutes les réservations.

### `/admin/bookings/{id}/edit` — Modifier une réservation
**Controller :** `AdminBookingController::edit`
Formulaire `AdminBookingType`. Recalcule le montant lors de la modification.

### `/admin/bookings/{id}/delete` — Supprimer une réservation
**Controller :** `AdminBookingController::delete`

---

### `/admin/comments/{page}` — Gestion des commentaires
**Controller :** `AdminCommentController::index`

### `/admin/comments/{id}/edit` — Modifier un commentaire
**Controller :** `AdminCommentController::edit`
Formulaire `AdminCommentType`.

### `/admin/comments/{id}/delete` — Supprimer un commentaire
**Controller :** `AdminCommentController::delete`

---

### `/admin/users/{page}` — Gestion des utilisateurs
**Controller :** `AdminUserController::index`
Tableau paginé de tous les utilisateurs.

### `/admin/user/{id}/edit` — Modifier un utilisateur
**Controller :** `AdminUserController::edit`
Formulaire `UserType`.

### `/admin/user/{id}/delete` — Supprimer un utilisateur
**Controller :** `AdminUserController::delete`
Vérifie l'absence de réservations avant suppression.

---

### `/admin/login` — Connexion admin
**Controller :** `AdminAccountController::login`
**Template :** `admin/account/login.html.twig`

---

## Sécurité

```yaml
# security.yaml (résumé)
firewalls:
  main:
    form_login:
      login_path: account_login
      check_path: account_login
      default_target_path: homepage
    logout:
      path: account_logout
      target: homepage
    remember_me:
      lifetime: 604800   # 7 jours

access_control:
  - { path: ^/admin, roles: ROLE_ADMIN }
  - { path: ^/account, roles: ROLE_USER }
```

**Contrôle d'accès fin sur les annonces :**
```php
#[IsGranted(
    new Expression("is_granted('ROLE_USER') and user === subject.getAuthor()"),
    subject: 'ad'
)]
```
Un utilisateur ne peut modifier ou supprimer que ses propres annonces.

---

## Services

### StatsService
Calcule les statistiques globales pour le tableau de bord admin :
- `getStats()` — compte total : users, ads, bookings, comments
- `getAdsStats('DESC'|'ASC')` — top/flop 5 annonces par note moyenne (requête DQL avec JOIN et GROUP BY)

### PaginationService
Service générique de pagination utilisé dans tout l'espace admin.
Paramètres : classe d'entité, numéro de page, limite (défaut : 10 par page).

---

## FormTypes

| FormType             | Entité cible   | Usage                                      |
|----------------------|----------------|--------------------------------------------|
| RegistrationType     | User           | Inscription                                |
| AccountType          | User           | Modification du profil                     |
| PasswordUpdateType   | PasswordUpdate | Changement de mot de passe                 |
| UserType             | User           | Édition admin d'un utilisateur             |
| AdType               | Ad             | Création/modification d'annonce            |
| ImageType            | Image          | Sous-formulaire image (dans AdType)        |
| BookingType          | Booking        | Réservation d'une annonce                  |
| AdminBookingType     | Booking        | Édition admin d'une réservation            |
| CommentType          | Comment        | Dépôt d'un avis après réservation          |
| AdminCommentType     | Comment        | Édition admin d'un commentaire             |

**DataTransformer :** `FrenchToDateTimeTransformer` convertit les dates `dd/mm/yyyy` (saisie utilisateur) en objets `DateTime` Symfony.

---

## Fixtures de développement

**Commande :** `php bin/console doctrine:fixtures:load`

Données générées (avec FakerPHP `fr_FR`) :
- **1 rôle** : `ROLE_ADMIN`
- **1 admin** : `badr.bechtioui@gmail.com` / `password`
- **10 utilisateurs** aléatoires / `password`
- **30 annonces** avec images et métadonnées
- **~139 réservations** réparties sur les 6 derniers mois
- **~76 commentaires** avec notes de 1 à 5

---

## Design & Templates

**Thème :** Noir Absolu — Luxe 3D
- Palette : obsidienne `#06060c` + or `#c8923a` + champagne `#e5b56a`
- Typographie : **Cormorant Garamond** (serif luxe) + **Outfit** (sans-serif moderne)
- Effets : cards 3D avec tilt au hover (JS), glassmorphism, radial glows, grid CSS animée
- Design système via CSS custom properties dans `base.html.twig`

| Template                         | Description                                |
|----------------------------------|--------------------------------------------|
| `base.html.twig`                 | Layout global, design system CSS           |
| `partiels/header.html.twig`      | Navbar fixe glassmorphism + dropdown       |
| `partiels/footer.html.twig`      | Footer 3 colonnes avec réseaux sociaux     |
| `home.html.twig`                 | Hero 3D, top annonces, top hôtes, CTA      |
| `ad/_ad.html.twig`               | Card annonce réutilisable (3D hover)       |
| `ad/index.html.twig`             | Liste toutes les annonces                  |
| `ad/show.html.twig`              | Détail annonce avec sidebar sticky         |
| `ad/new.html.twig`               | Formulaire création annonce                |
| `ad/edit.html.twig`              | Formulaire modification annonce            |
| `account/login.html.twig`        | Page connexion centrée                     |
| `account/registration.html.twig` | Page inscription                           |
| `account/profile.html.twig`      | Modifier le profil                         |
| `account/password.html.twig`     | Changer le mot de passe                    |
| `account/bookings.html.twig`     | Mes réservations                           |
| `booking/book.html.twig`         | Formulaire de réservation                  |
| `booking/show.html.twig`         | Confirmation + formulaire commentaire      |
| `user/index.html.twig`           | Profil public d'un hôte                    |
| `admin/dashboard/index.html.twig`| Tableau de bord admin                      |
| `admin/ad/*`                     | CRUD annonces admin                        |
| `admin/booking/*`                | CRUD réservations admin                    |
| `admin/comment/*`                | CRUD commentaires admin                    |
| `admin/user/*`                   | CRUD utilisateurs admin                    |

---

## Commandes utiles

```bash
# Démarrer l'environnement
ddev start

# Accéder au shell PHP
ddev ssh

# Vider le cache
php bin/console cache:clear

# Recharger les fixtures (efface la BDD)
php bin/console doctrine:fixtures:load

# Lister toutes les routes
php bin/console debug:router

# Valider le schéma Doctrine
php bin/console doctrine:schema:validate

# Synchroniser la BDD
php bin/console doctrine:schema:update --force
```

---

## Comptes de test

| Email                         | Mot de passe | Rôle       |
|-------------------------------|--------------|------------|
| badr.bechtioui@gmail.com      | password     | ROLE_ADMIN |
| *(utilisateurs Faker)*        | password     | ROLE_USER  |

URL locale : **https://reserhotel.ddev.site**
