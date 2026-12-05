# Audit OWASP Top 10 (2025) — JobPilot

| | |
|---|---|
| Date | 5 décembre 2026 |
| Commit audité | `5650421` (branche `main`, fusion de la PR #16) |
| Méthode | Audit assisté par IA, relu par l'auteur ; outils : lecture du code (routes, contrôleurs, middlewares, policies, gates, FormRequest, vues Blade et Livewire, migrations, configuration, CI), comparaison avec les sources de `laravel/fortify` v1.44.0, `actionlint` pour le workflow |
| Périmètre | Application Laravel 13 (Fortify, Livewire 4, Flux), SQLite en local, workflows GitHub Actions |
| Hors périmètre | Serveur de production (aucun déploiement), tests d'intrusion dynamiques |

L'application n'appelle aucun LLM (aucune dépendance ni aucun appel vers Gemini, Claude, OpenAI ou Ollama) : la section OWASP Top 10 for LLM Applications ne s'applique pas. Seul le workflow `audit-ia.yml` utilise un LLM, en CI, sur le diff des PR ; ses garde-fous sont décrits en fin de document.

## Synthèse

| Catégorie | Constats | Gravité max. | Contrôle automatique |
|---|---|---|---|
| A01 Contrôle d'accès défaillant | 0 | — | Tests Pest (`OffreAutorisationTest`, `DonneesAutorisationTest`, `CandidatureTest`) |
| A02 Mauvaise configuration de sécurité | 2 | moyenne | Aucun (piste : test d'en-têtes, ZAP baseline) |
| A03 Chaîne d'approvisionnement logicielle | 2 | faible | `composer audit`, `npm audit`, Dependabot |
| A04 Défaillances cryptographiques | 1 | faible | Aucun |
| A05 Injection | 1 | faible | Tests `RechercheOffresTest`, `ValidationTest`, Larastan |
| A06 Conception non sécurisée | 1 | faible | Tests `PaginationTest`, `LimiteDeDebitTest` |
| A07 Défaillances d'authentification | 3 | moyenne | Tests `Auth/*`, `Settings/SecurityTest` |
| A08 Intégrité des logiciels ou des données | 0 | — | Actions épinglées par SHA, revue `audit-ia.yml` |
| A09 Journalisation et alerte | 1 | moyenne | Aucun |
| A10 Conditions exceptionnelles | 1 | faible | Larastan niveau 7, `preventLazyLoading` |

**Total : 0 critique, 0 élevé, 5 moyens, 7 faibles.** Aucun constat critique ni élevé : aucune correction de code n'a été faite dans cette passe. Les constats moyens et faibles sont listés avec une piste.

---

## A01 — Contrôle d'accès défaillant

**Ce qui protège**
- Quatre rôles en enum (`app/Enums/Role.php:5`), lus en base à chaque requête ; le rôle n'est pas *fillable* (`app/Models/User.php:35`) et n'est changé qu'explicitement par l'admin (`app/Http/Controllers/Admin/UserController.php:28`), jamais pour soi-même (`UserController.php:24`).
- Middleware `role` (`app/Http/Middleware/EnsureUserHasRole.php:18`) sur entreprises, candidats et administration (`routes/web.php:41`, `routes/web.php:48`).
- `OfferPolicy` : l'éditeur ne modifie que ses offres (`app/Policies/OfferPolicy.php:21-25`), seul l'admin supprime (`OfferPolicy.php:28`) ; appliquée par `#[Authorize]` sur chaque action (`app/Http/Controllers/OfferController.php:64-143`).
- L'auteur d'une offre est l'utilisateur connecté, jamais un champ du formulaire (`OfferController.php:96`).
- `Gate::before` refuse tout droit sans e-mail vérifié (`app/Providers/AppServiceProvider.php:35`), y compris sur la page publique d'une offre où la liste des candidats n'est chargée que pour `gerer-donnees` (`OfferController.php:109-113`).
- Candidatures : policy `apply` / `withdraw` (`OfferPolicy.php:34-43`) et unicité en base (`database/migrations/2026_09_28_143230_create_candidat_offer_table.php:22`).
- Le dernier admin ne peut pas supprimer son compte (`resources/views/pages/settings/⚡delete-user-modal.blade.php:28`).
- Composants Livewire : propriétés sensibles en `#[Locked]` et passkeys cherchées dans `auth()->user()->passkeys()` (`resources/views/pages/settings/⚡security.blade.php:115-131`).

**Ce qui manque** : rien de notable.

**Contrôle automatique** : la matrice des droits est couverte par `tests/Feature/OffreAutorisationTest.php`, `DonneesAutorisationTest.php` et `CandidatureTest.php`, lancés à chaque PR par `tests.yml`.

## A02 — Mauvaise configuration de sécurité

**Ce qui protège**
- CSRF du groupe `web` sur tous les formulaires ; cookies de session `http_only` et `SameSite=lax` (`config/session.php:185`, `config/session.php:202`), sérialisation JSON (`config/session.php:231`).
- `.env` ignoré par git (`.gitignore:10`), `DB::prohibitDestructiveCommands` en production (`AppServiceProvider.php:55`).
- `.htaccess` sans listage de répertoires (`public/.htaccess:3`).

**Constats**

| # | Gravité | Constat | Piste |
|---|---|---|---|
| A02-1 | moyenne | Aucun en-tête de sécurité HTTP : ni `Content-Security-Policy`, ni `X-Frame-Options`/`frame-ancestors` (clic détourné possible sur la page d'administration des rôles), ni `X-Content-Type-Options`, `Referrer-Policy`, `Strict-Transport-Security` (`bootstrap/app.php:15-20`). | Middleware `SecurityHeaders` ajouté au groupe `web`, avec un test Pest qui vérifie les en-têtes sur `/offres` ; CSP compatible Livewire/Vite (nonce). |
| A02-2 | faible | `.env.example` est réglé pour le développement (`APP_DEBUG=true`, `LOG_LEVEL=debug`, `SESSION_SECURE_COOKIE` absent) : recopié tel quel en production, il afficherait les traces d'erreur. | Section « Mise en production » dans le README (`APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`). |

**Contrôle automatique** : aucun aujourd'hui ; un test d'en-têtes et un scan ZAP baseline couvriraient A02-1.

## A03 — Défaillances de la chaîne d'approvisionnement logicielle

**Ce qui protège**
- `composer.lock` et `package-lock.json` versionnés ; `composer audit` et `npm audit --audit-level=high` bloquent la CI (`.github/workflows/tests.yml:42-46`).
- Actions et images Docker épinglées par SHA / empreinte (`tests.yml:21`, `tests.yml:65`).
- Dependabot pour actions, Composer et npm, avec délai de 5 jours (`.github/dependabot.yml:7`).
- `ignore-scripts=true` dans `.npmrc:1` : aucun script d'installation npm exécuté.

**Constats**

| # | Gravité | Constat | Piste |
|---|---|---|---|
| A03-1 | faible | Pas de recherche de secrets ni d'analyse statique de sécurité en CI. | Job Gitleaks (épinglé par SHA) et Semgrep `p/php` + `p/laravel`. |
| A03-2 | faible | `composer setup` lance `npm install` (`composer.json:51`) : en CI, le lockfile peut être réécrit au lieu d'être respecté. | `npm ci` dans le script `setup` (ou une étape dédiée en CI). |

## A04 — Défaillances cryptographiques

**Ce qui protège**
- Mots de passe hachés par le cast `hashed` (bcrypt, `BCRYPT_ROUNDS=12`) (`app/Models/User.php:56`), jamais exposés (`#[Hidden]`, `User.php:36`).
- Secrets 2FA chiffrés par Fortify avec `APP_KEY` ; politique de mot de passe forte en production (12 caractères, casse mixte, symboles, `uncompromised()`) (`AppServiceProvider.php:59-67`).

**Constats**

| # | Gravité | Constat | Piste |
|---|---|---|---|
| A04-1 | faible | `SESSION_ENCRYPT=false` (`.env.example:32`) : les sessions en base ne sont pas chiffrées ; et le secret des identifiants de passkeys retombe sur `APP_KEY` (`config/fortify.php:148`), donc une rotation de clé invaliderait les passkeys. | `SESSION_ENCRYPT=true` en production ; `PASSKEYS_USER_HANDLE_SECRET` dédié documenté dans `.env.example`. |

## A05 — Injection

**Ce qui protège**
- Requêtes Eloquent paramétrées ; les seuls `whereRaw` utilisent des paramètres liés et échappent `%`, `_` et `!` (`app/Models/Offer.php:50-61`).
- Filtres d'URL bornés et liste blanche pour le contrat (`OfferController.php:47-61`).
- Validation par FormRequest, contrôleurs limités à `validated()` / `safe()->only()` (`app/Http/Requests/*.php`, `CandidatController.php:41`).
- Blade échappe toutes les sorties `{{ }}`, y compris les messages flash qui contiennent des noms saisis (`resources/views/layouts/app.blade.php:15`).

**Constats**

| # | Gravité | Constat | Piste |
|---|---|---|---|
| A05-1 | faible | Une seule sortie non échappée : `{!! $qrCodeSvg !!}` (`resources/views/pages/settings/⚡two-factor-setup-modal.blade.php:226`). Le SVG est produit côté serveur par Fortify à partir du secret de l'utilisateur, sans donnée saisie : pas exploitable aujourd'hui. | Garder ce point en tête de la revue de PR ; règle Semgrep qui signale tout nouveau `{!!`. |

**Contrôle automatique** : `RechercheOffresTest.php` (caractères spéciaux dans la recherche), `ValidationTest.php`, Larastan niveau 7.

## A06 — Conception non sécurisée

**Ce qui protège**
- Matrice des droits documentée (README, « Qui peut faire quoi ») et testée.
- Limite de 60 écritures par minute et par utilisateur (`routes/web.php:41`, `OfferController.php:19`, `CandidatureController.php:19`) ; listes paginées.
- Suppression d'une entreprise refusée si elle a encore des offres (`CompanyController.php:85`), clés étrangères `restrictOnDelete` / `cascadeOnDelete` cohérentes.

**Constats**

| # | Gravité | Constat | Piste |
|---|---|---|---|
| A06-1 | faible | Listes non bornées dans les formulaires et fiches (toutes les offres : `CandidatController.php:31`, `CandidatController.php:68` ; toutes les entreprises : `OfferController.php:87`) — déjà listé dans « Limites connues ». Réservé aux éditeurs et admins. | Champ de recherche avec autocomplétion, ou pagination des fiches. |

## A07 — Défaillances d'authentification

**Ce qui protège**
- Fortify : régénération de session à la connexion, vérification d'e-mail, 2FA TOTP avec confirmation, passkeys, confirmation du mot de passe pour les réglages de sécurité (`config/fortify.php:163-175`, `routes/settings.php:14-18`).
- Limites de débit : connexion 5/min par e-mail+IP, 2FA 5/min, passkeys 10/min (`app/Providers/FortifyServiceProvider.php:62-78`) ; lien de réinitialisation limité à un par minute et par compte (`config/auth.php:100`).
- E-mail mis en minuscules partout (`config/fortify.php:63`, `⚡profile.blade.php:38`) ; un changement d'e-mail retire la vérification (`⚡profile.blade.php:44`).

**Constats**

| # | Gravité | Constat | Piste |
|---|---|---|---|
| A07-1 | moyenne | Énumération des comptes : « Mot de passe oublié » répond « Aucun compte ne correspond à cette adresse e-mail » (`lang/fr/passwords.php:11`, message renvoyé par Fortify quand le compte n'existe pas). | Toujours afficher le message de succès (réponse `FailedPasswordResetLinkRequestResponse` personnalisée), avec un test qui compare les deux réponses. |
| A07-2 | moyenne | Inscription et demande de lien de réinitialisation sans limite de débit par IP (routes Fortify `register.store` et `password.email`, sans `throttle`) : création de comptes en masse, envoi d'e-mails en rafale vers des adresses différentes. | `throttle` sur ces routes (via un middleware de groupe ou `RateLimiter`), test sur la 7ᵉ requête → 429. |
| A07-3 | moyenne | Changer son mot de passe ne déconnecte pas les autres sessions (`⚡security.blade.php:82`) ; le middleware `AuthenticateSession` n'est pas activé. Une session volée reste valide. | `Auth::logoutOtherDevices()` après la mise à jour ou middleware `auth.session`, avec un test. |

**Contrôle automatique** : `tests/Feature/Auth/*` (connexion, 2FA, réinitialisation, vérification), `Settings/SecurityTest.php`.

## A08 — Défaillances d'intégrité des logiciels ou des données

**Ce qui protège**
- Sessions sérialisées en JSON, pas en `php` (`config/session.php:231`) : pas de chaîne de gadgets en cas de fuite d'`APP_KEY`.
- Propriétés Livewire sensibles `#[Locked]` (`⚡security.blade.php:29-41`) ; liens de vérification signés.
- CI : actions épinglées par SHA, `persist-credentials: false`, `permissions: contents: read` (`tests.yml:12`) ; nouveau workflow `audit-ia.yml` sur `pull_request` uniquement, sans fork.

**Ce qui manque** : rien de notable (voir A03-2 pour le lockfile npm).

## A09 — Défaillances de journalisation et d'alerte

**Ce qui protège** : journal Laravel par défaut (`config/logging.php:21`), erreurs 500 journalisées.

**Constats**

| # | Gravité | Constat | Piste |
|---|---|---|---|
| A09-1 | moyenne | Aucun événement de sécurité n'est journalisé : changement de rôle (`UserController.php:28-29`), suppression d'offre ou de compte, échecs de connexion répétés, 403. Impossible de reconstituer qui a fait quoi. | Écouteurs sur les événements `Failed`, `Lockout`, `PasswordReset` et un `Log::channel('securite')` dans `updateRole` (acteur, cible, ancien et nouveau rôle), avec un test `Log::spy()`. |

## A10 — Mauvaise gestion des conditions exceptionnelles

**Ce qui protège**
- Page 403 en français qui n'affiche que le message prévu (`resources/views/errors/403.blade.php:3-9`) ; réponses JSON pour les requêtes qui l'attendent (`bootstrap/app.php:22`).
- Filtres d'URL tolérants : une valeur invalide est ignorée, sans erreur ni redirection (`OfferController.php:47-61`).
- `Model::preventLazyLoading` hors production (`AppServiceProvider.php:45`), Larastan niveau 7.

**Constats**

| # | Gravité | Constat | Piste |
|---|---|---|---|
| A10-1 | faible | `Role::from()` dans le middleware (`EnsureUserHasRole.php:16`) : une faute de frappe dans un `role:…` de route lève une `ValueError` (erreur 500) au lieu d'un refus. Erreur de développeur, pas de l'utilisateur. | Test unitaire qui parcourt les routes et vérifie que chaque paramètre `role:` est un rôle connu. |

---

## Revue IA sur chaque PR (`.github/workflows/audit-ia.yml`)

- Déclencheur `pull_request` (jamais `pull_request_target`), sauté pour les brouillons et les PR venues d'un fork.
- Un premier job, sans action tierce, vérifie la présence du secret `CLAUDE_CODE_OAUTH_TOKEN` ; s'il manque, la revue est sautée avec un avis et la PR reste verte.
- `anthropics/claude-code-action` et `actions/checkout` épinglés par SHA, `persist-credentials: false`, permissions `contents: read` et `pull-requests: write` ; jeton GitHub du job, donc pas de `id-token: write`.
- Le diff, la liste des fichiers et le journal de la PR sont préparés par une étape shell déterministe (`.audit-ia/pr.diff`, `pr.stat`, `pr.log`) ; aucun texte de PR (titre, corps, branche) n'est interpolé dans un bloc `run:`.
- Avant la revue, toute configuration d'agent apportée par la PR (`CLAUDE.md`, `AGENTS.md`, `.mcp.json`, dossiers `.claude/`), à toute profondeur, est retirée de l'espace de travail : elle reste visible dans le diff mais ne pilote pas l'agent.
- Les liens symboliques apportés par la PR sont aussi supprimés (`find . -type l -not -path "./.git/*" -delete`), pour qu'un lien ne fasse pas lire à l'agent un fichier hors du dépôt ; le bloc `run:` a été vérifié avec `bash -n` et le YAML avec `yaml.safe_load`.
- **Ce que l'agent peut faire** : lire des fichiers avec `Read`, `Grep` et `Glob` (le diff préparé, le code à la tête de la PR, `docs/OWASP.md`), puis rendre un JSON validé par un schéma strict (`critiques`, `elevees`, `moyennes`, `faibles`, `summary_markdown`).
- **Ce qu'il ne peut pas faire** : aucun `Bash` (donc ni `git`, ni `gh`, ni `git diff --no-index`/`--output=` qui permettraient de lire ou d'écrire hors du dépôt), aucune écriture (`Edit`, `Write`…), aucun accès réseau (`WebFetch`, `WebSearch`), aucun sous-agent, aucune publication. Les jetons (`CLAUDE_CODE_OAUTH_TOKEN`, jeton GitHub du job) restent dans l'environnement du processus : la lecture de `/proc` et `/sys` est donc interdite (`Read(//proc/**)`, `Read(//sys/**)` : deux barres pour un chemin absolu), pour que `/proc/self/environ` ne puisse pas les exposer. Le mode `--permission-mode dontAsk` refuse tout ce qui n'est pas explicitement autorisé, et `CLAUDE_CODE_SUBPROCESS_ENV_SCRUB=1` retire les jetons de l'environnement des sous-processus.
- Garde-fous LLM appliqués au workflow lui-même : le prompt déclare le contenu de la PR non fiable (LLM01) ; outils réduits à la lecture, publication confiée au workflow (LLM06) ; `--max-turns 30` et `timeout-minutes: 20` (LLM10) ; la sortie n'est jamais exécutée : elle passe par l'environnement et `jq`, puis est publiée en texte Markdown (LLM05).
- Publication : une étape shell crée ou met à jour **un seul** commentaire, repéré par le marqueur `<!-- audit-ia -->`, via `jq` et `gh api`, après un contrôle qui refuse (sans afficher le texte) tout commentaire contenant un motif de jeton (`sk-ant-`, `ghp_`, `ghs_`, `gho_`, `github_pat_`).
- Fail-closed : sortie structurée absente ou invalide, le job échoue ; un constat critique (`critiques` > 0) fait aussi échouer le job.

## Historique

| Date | Commit | Changement |
|---|---|---|
| 2026-12-05 | `5650421` | Premier audit OWASP Top 10 2025 : 0 critique, 0 élevé, 5 moyens, 7 faibles ; ajout de la revue IA des PR. |
| 2026-12-05 | `5650421` | Revue IA durcie : agent limité à `Read`, `Grep`, `Glob` (plus de `git diff` ni de `gh pr comment`), `/proc` interdit, configuration d'agent de la PR retirée, commentaire publié par le workflow, échec si la sortie est invalide ; référence A07-1 corrigée (`passwords.php:11`). |
| 2026-12-05 | `5650421` | Revue IA : règles `Read(//proc/**)` et `Read(//sys/**)` (chemins absolus), `--permission-mode dontAsk`, `CLAUDE_CODE_SUBPROCESS_ENV_SCRUB`, refus de publier un commentaire contenant un jeton. |
| 2026-12-05 | `5650421` | Revue IA : suppression des liens symboliques de la PR avant la revue. |
