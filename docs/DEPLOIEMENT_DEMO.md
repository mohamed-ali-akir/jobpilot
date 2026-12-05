# Héberger la démo sur alwaysdata

Guide pas à pas pour mettre JobPilot en ligne sur [alwaysdata](https://www.alwaysdata.com) (offre gratuite, PHP, SSH, Node). Rien n'est déployé par le dépôt tant que ces étapes ne sont pas faites : le workflow `deploy-demo.yml` se saute sans secret.

> Une démo publique expose des comptes dont le mot de passe est connu de tous. Utilise des mots de passe propres à la démo (étape 4), jamais ceux du dépôt, et ne mets aucune vraie donnée dedans.

## 1. Créer le compte et le site

1. Crée un compte alwaysdata (offre gratuite). Note l'identifiant du compte, par exemple `monpseudo`.
2. Dans **Accès distants > SSH**, active la connexion SSH pour l'utilisateur du compte et ajoute ta clé publique.
3. Dans **Web > Sites**, crée un site :
   - **Type** : PHP, version 8.4 ou plus (la même que `composer.json`) ;
   - **Adresses** : `monpseudo.alwaysdata.net` ;
   - **Racine** : `/www/jobpilot/public` (le dossier `public/`, jamais la racine du projet).

## 2. Récupérer le code

```bash
ssh monpseudo@ssh-monpseudo.alwaysdata.net
cd ~/www
git clone https://github.com/mohamed-ali-akir/jobpilot.git
cd jobpilot
composer install --no-dev --optimize-autoloader
npm ci && npm run build
```

## 3. Configurer l'environnement

```bash
cp .env.example .env
php artisan key:generate
```

Puis édite `.env` sur le serveur (ce fichier n'est jamais versionné) :

| Variable | Valeur |
|---|---|
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_URL` | `https://monpseudo.alwaysdata.net` |
| `DB_CONNECTION` | `sqlite` (fichier local, suffisant pour une démo) |
| `DB_DATABASE` | `/home/monpseudo/www/jobpilot/database/database.sqlite` |
| `MAIL_MAILER` | `log` (aucun e-mail réel) |
| `SESSION_SECURE_COOKIE` | `true` |

Pour MySQL à la place de SQLite : crée la base dans **Bases de données > MySQL**, puis renseigne `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` avec les valeurs données par alwaysdata.

## 4. Créer la base, les données et les mots de passe

Une seule commande enchaînée (`&&`) : le seeder crée les comptes avec un mot de passe connu, et l'étape suivante le remplace aussitôt par un mot de passe aléatoire. Si une étape échoue, la suite ne s'exécute pas : ne mets pas le site en ligne avant que toute la commande ait réussi.

```bash
touch database/database.sqlite
php artisan migrate --force --seed && php artisan tinker --execute '
foreach (App\Models\User::all() as $u) {
    $mdp = Illuminate\Support\Str::password(16, symbols: false);
    $u->forceFill(["password" => $mdp])->save();   // haché par le cast du modèle
    echo $u->email, "  ", $mdp, PHP_EOL;
}' && php artisan config:cache && php artisan route:cache && php artisan view:cache
```

`--seed` crée les cinq comptes de démonstration du README (`admin@jobpilot.test`, `editeur@jobpilot.test`, `editrice@jobpilot.test`, `candidat@jobpilot.test`, `visiteur@jobpilot.test`), 4 entreprises fictives et des offres. Chaque compte reçoit un mot de passe aléatoire, affiché une seule fois : garde-les dans ton gestionnaire de mots de passe (jamais dans le dépôt). Communique le mot de passe d'un compte (visiteur, candidat…) au recruteur seulement si tu veux qu'il le teste ; garde celui de l'admin pour toi.

## 5. Vérifier les droits d'écriture

`storage/` et `bootstrap/cache/` doivent être modifiables par l'utilisateur du site (c'est le cas par défaut sur alwaysdata, car tout appartient au même utilisateur). Si une page affiche une erreur 500, lis `storage/logs/laravel.log`.

## 6. Déploiements suivants

### À la main

```bash
ssh monpseudo@ssh-monpseudo.alwaysdata.net 'bash ~/www/jobpilot/scripts/deploy-demo.sh'
```

Le script met le code à jour depuis `main`, installe les dépendances, compile les assets, lance les migrations et remet les caches.

### Depuis GitHub Actions (optionnel)

Le workflow `.github/workflows/deploy-demo.yml` se lance à la main (onglet Actions > deploy-demo > Run workflow), uniquement sur `main`. Sans les secrets ci-dessous, il se saute sans erreur.

Dans **Settings > Secrets and variables > Actions** du dépôt :

| Nom | Type | Contenu |
|---|---|---|
| `ALWAYSDATA_SSH_HOST` | secret | `ssh-monpseudo.alwaysdata.net` |
| `ALWAYSDATA_SSH_USER` | secret | `monpseudo` |
| `ALWAYSDATA_SSH_KEY` | secret | clé privée dédiée au déploiement (crée-en une nouvelle : `ssh-keygen -t ed25519 -f deploy_jobpilot`), sa clé publique est ajoutée côté alwaysdata |
| `ALWAYSDATA_KNOWN_HOSTS` | secret | résultat de `ssh-keyscan ssh-monpseudo.alwaysdata.net` (la clé du serveur est vérifiée, pas acceptée à l'aveugle) |
| `ALWAYSDATA_APP_DIR` | variable | `/home/monpseudo/www/jobpilot` |

## 7. Après la mise en ligne

- Ajoute l'adresse de la démo dans le README (et retire la ligne « Pas de démo en ligne » de « Limites connues »).
- Le plan gratuit met le site en veille et limite l'espace disque : la première page peut être lente.
- Pour repartir de zéro : relance la commande de l'étape 4 en remplaçant `migrate` par `migrate:fresh`.
