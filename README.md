# JobPilot

Application Laravel de gestion d'offres d'emploi : des éditeurs publient des offres pour des entreprises, des candidats y postulent, et un administrateur attribue les rôles. C'est mon projet fil rouge du cours Laravel en BTS SIO SLAM.

[![tests](https://github.com/mohamed-ali-akir/jobpilot/actions/workflows/tests.yml/badge.svg)](https://github.com/mohamed-ali-akir/jobpilot/actions/workflows/tests.yml)
[![Licence MIT](https://img.shields.io/badge/licence-MIT-blue.svg)](LICENSE)

## Ce que ça fait

- **Offres d'emploi** : liste et détail visibles sans compte ; création, modification et suppression selon le rôle.
- **Entreprises et candidats** : listes, fiches et formulaires pour les éditeurs et les admins.
- **Candidatures** : un candidat postule à une offre en un clic, retire sa candidature et retrouve ses envois dans « Mes candidatures ».
- **Cinq niveaux de droits** : invité, visiteur, candidat, éditeur, admin (voir la matrice plus bas).
- **Administration** : l'admin change le rôle de chaque compte depuis une page dédiée.
- **Comptes** : inscription, vérification de l'e-mail, mot de passe oublié, double authentification et clés d'accès (fournis par le starter kit Laravel et Fortify).
- **Interface en français**, y compris les messages de validation.

## Aperçu

| Offres filtrées sur Paris | Fiche d'offre et ses candidats | Utilisateurs et rôles |
|---|---|---|
| ![Liste des offres d'emploi filtrée sur la ville de Paris](docs/captures/jobpilot-offres.png) | ![Fiche d'une offre avec la liste des candidats qui y ont postulé](docs/captures/jobpilot-fiche.png) | ![Page d'administration listant les utilisateurs et leur rôle](docs/captures/jobpilot-roles.png) |

## Stack

| Couche | Outil | Version |
|---|---|---|
| Langage | PHP | 8.4 ou plus |
| Framework | Laravel | 13 |
| Authentification | Laravel Fortify | 1.x |
| Vues | Blade, composants Flux | Flux 2 |
| Pages de réglages du compte | Livewire | 4 |
| Styles | Tailwind CSS (compilé par Vite) | 4 |
| Base de données | SQLite | fichier local |
| Tests | Pest | 5 |
| Qualité | Laravel Pint, PHPStan (Larastan, niveau 7) | |

Les pages de JobPilot (offres, entreprises, candidats, candidatures, administration) sont des contrôleurs et des vues Blade classiques. Livewire ne sert qu'aux pages de réglages du starter kit.

## Démarrer

Il faut PHP 8.4 ou plus avec l'extension SQLite, Composer et Node.js.

```bash
git clone https://github.com/mohamed-ali-akir/jobpilot.git
cd jobpilot
composer install
cp .env.example .env            # sous PowerShell : copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed  # crée database/database.sqlite et les données de démonstration
npm install
npm run build
php artisan serve
```

L'application répond sur <http://localhost:8000>.

### Comptes de démonstration

Ils sont créés par `database/seeders/DatabaseSeeder.php`. Le mot de passe est `password` pour tous.

| E-mail | Nom | Rôle |
|---|---|---|
| `admin@jobpilot.test` | Alice Admin | Admin |
| `editeur@jobpilot.test` | Eddy Éditeur | Éditeur |
| `editrice@jobpilot.test` | Emma Éditrice | Éditeur |
| `candidat@jobpilot.test` | Lina Martin | Candidat (2 candidatures) |
| `visiteur@jobpilot.test` | Victor Visiteur | Visiteur |

Le seeder crée aussi 4 entreprises fictives (Brico Horizon, Maison Lumière…), 8 offres réparties au hasard entre les deux éditeurs, et 6 candidats sans compte.

Un compte créé par le formulaire d'inscription a le rôle Visiteur et doit vérifier son e-mail. En local, aucun e-mail ne part : le lien de vérification est écrit dans `storage/logs/laravel.log`.

## Qui peut faire quoi

| Action | Invité | Visiteur | Candidat | Éditeur | Admin |
|---|:-:|:-:|:-:|:-:|:-:|
| Voir la liste et le détail des offres | oui | oui | oui | oui | oui |
| Voir son profil et le tableau de bord | non | oui | oui | oui | oui |
| Postuler, retirer sa candidature | non | non | oui | non | non |
| Créer une offre | non | non | non | oui | oui |
| Modifier une offre | non | non | non | les siennes | toutes |
| Supprimer une offre | non | non | non | non | oui |
| Voir et ajouter des entreprises et des candidats | non | non | non | oui | oui |
| Modifier ou supprimer une entreprise ou un candidat | non | non | non | non | oui |
| Changer le rôle d'un compte | non | non | non | non | oui |

Un admin ne peut pas changer son propre rôle, et le dernier admin ne peut pas supprimer son compte. À part la page de profil et ses réglages, tout ce qui demande un compte demande aussi un e-mail vérifié : avant la vérification, aucun lien réservé à un rôle n'est affiché.

## Tests

```bash
npm run build       # une fois : les tests de pages ont besoin des fichiers compilés par Vite
php artisan test    # les tests Pest
composer test       # Pint, puis PHPStan, puis les tests (c'est ce que lance la CI)
composer audit      # failles connues des dépendances PHP (la CI le lance aussi)
npm audit           # pareil pour les dépendances npm (la CI échoue à partir du niveau « high »)
```

Les tests utilisent une base SQLite en mémoire. La CI rejoue aussi les migrations sous MySQL 8.4 et MariaDB 11.8 (deux allers-retours) et y vérifie les index des listes. Les tests couvrent :

- le CRUD des offres, des entreprises et des candidats (`JobPilotTest`) ;
- la matrice des droits, rôle par rôle (`OffreAutorisationTest`, `DonneesAutorisationTest`, `CandidatureTest`) ;
- la validation, la pagination et la limite de débit (`ValidationTest`, `PaginationTest`, `LimiteDeDebitTest`) ;
- l'interface en français et la navigation (`LangueTest`, `NavigationTest`) ;
- l'authentification et les réglages du compte (`tests/Feature/Auth`, `tests/Feature/Settings`).

## Architecture

```
app/Enums/Role.php            les 4 rôles d'un compte
app/Http/Controllers/         un contrôleur par entité, Admin/UserController pour les rôles
app/Http/Middleware/          EnsureUserHasRole : ->middleware('role:editeur,admin')
app/Http/Requests/            validation des formulaires, messages en français
app/Models/                   User, Offer, Company, Candidat
app/Policies/OfferPolicy.php  qui peut créer, modifier, supprimer une offre ou y postuler
app/Providers/AppServiceProvider.php   Gates (droits qui ne portent pas sur une offre précise)
app/View/Components/OffreCard.php      la carte d'une offre, réutilisée sur 5 pages
lang/                         traductions françaises
resources/views/              offres/, entreprises/, candidats/, candidatures/, admin/
routes/web.php                routes nommées offres.*, entreprises.*, candidats.*, admin.*
```

Relations : une entreprise a plusieurs offres (`Company hasMany Offer`), une offre a un auteur (`Offer belongsTo User`), un candidat postule à plusieurs offres (`Candidat belongsToMany Offer`, table pivot `candidat_offer`), et un compte candidat a une fiche candidat (`User hasOne Candidat`).

```bash
php artisan route:list --except-vendor   # toutes les routes de l'application
```

### Ce que chaque séance du cours a apporté

| Séance | Éléments |
|---|---|
| 2 – Blade | Layout global `layouts/app.blade.php` (`@extends` / `@section` / `@yield`), boucles `@foreach` / `@forelse`, composant `<x-offre-card>` avec badge dynamique selon le type de contrat et slot pour les actions, `@include` des formulaires |
| 3 – Migrations & relations | Modèles `Offer`, `Company`, `Candidat` ; `Company hasMany Offer`, `Offer belongsTo Company`, `Candidat belongsToMany Offer` (table pivot `candidat_offer`) ; clés `company_id`, `offer_id`, `candidat_id` ; factories et seeders |
| 4 – Contrôleurs & routing | `OfferController`, `CompanyController`, `CandidatController` (ressources), `DashboardController` (invocable), routes nommées `offres.*`, `entreprises.*`, `candidats.*` |
| 5 – CRUD & flash | CRUD complet des trois entités (index, create, store, show, edit, update, destroy), validation par FormRequest avec messages en français, messages flash de succès / d'erreur affichés dans le layout, lien de retour sur les formulaires |
| 6 – Rôles et droits | Enum `Role`, middleware `role`, `OfferPolicy`, Gates, attributs `#[Middleware]` et `#[Authorize]` sur les contrôleurs, page d'administration des rôles, auteur d'une offre (`user_id`) et page « Mes offres » |
| Suite – Rôle candidat | Lien entre un compte et sa fiche candidat, boutons Postuler / Retirer, page « Mes candidatures » |

## Sécurité

- Audit OWASP Top 10 (2025) assisté par IA : [docs/OWASP.md](docs/OWASP.md), revue IA sur chaque PR.
- Les routes protégées passent par `auth` et `verified`, puis par un contrôle de rôle quand l'action est réservée : middleware `role`, Policy ou Gate.
- Les boutons d'action ne s'affichent que pour ceux qui ont le droit (`@can`), et le serveur revérifie à chaque requête.
- L'auteur d'une offre est toujours l'utilisateur connecté, jamais une valeur du formulaire.
- Le rôle n'est pas modifiable par un formulaire d'inscription ou de profil : seul l'admin le change.
- Les formulaires sont validés côté serveur (FormRequest) ; les contrôleurs n'utilisent que les données validées.
- Les routes qui écrivent en base sont limitées à 60 requêtes par minute et par utilisateur.
- Les pages de liste (offres, mes offres, entreprises, candidats, mes candidatures, comptes) sont paginées et les relations chargées d'avance (`Model::preventLazyLoading` signale tout oubli hors production).

## Limites connues

- La recherche et les filtres ne portent que sur la liste des offres : pas de recherche sur les entreprises, les candidats ni les comptes.
- Les entreprises et les candidats n'ont pas d'auteur : un éditeur peut en ajouter, mais seul l'admin corrige ou supprime.
- Une fiche candidat se résume à un prénom et un nom : pas de CV ni de message de motivation.
- Les listes à l'intérieur d'une fiche (offres d'une entreprise ou d'un candidat, candidats d'une offre) ne sont pas paginées, pas plus que les listes de choix des formulaires (toutes les entreprises pour une offre, toutes les offres pour un candidat).
- La limite de débit ne couvre pas les formulaires Livewire des réglages du compte.
- Aucun e-mail n'est réellement envoyé avec la configuration fournie (`MAIL_MAILER=log`).
- Pas de démo en ligne pour l'instant : le projet tourne en local, avec SQLite. Un guide d'hébergement est prêt : [docs/DEPLOIEMENT_DEMO.md](docs/DEPLOIEMENT_DEMO.md).

## Licence

[MIT](LICENSE)
