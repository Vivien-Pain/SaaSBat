# Audit de Sécurité & Plan de Durcissement — SaaSBat

Ce document recense les points de contrôle critiques, les failles potentielles à vérifier et les actions de sécurisation à implémenter avant toute mise en production.

---

## 1. Contrôle d'accès & Isolation Multi-Tenant (IDOR)

En architecture SaaS B2B, le risque n°1 est l'accès horizontal (un artisan de l'entreprise A accède aux données de l'entreprise B en manipulant un `{id}` dans l'URL ou un payload POST).

| Cible | Vecteur d'attaque | Action corrective & vérification |
| :--- | :--- | :--- |
| **Voters Symfony** | Manipulation d'ID sur `Project`, `Client`, `Kit`, `Material`, `Photo` | Auditer tous les contrôleurs : s'assurer qu'aucune entité n'est modifiée ou supprimée sans `#[IsGranted(..., subject: '...')]`. Vérifier que chaque Voter compare strictement `$entity->getCompany() === $user->getCompany()` (ou `getUser()`). |
| **Formulaires `EntityType`** | Soumission d'un ID appartenant à une autre entreprise dans un `<select>` (ex. `client`, `material`, `photo`) | Toujours restreindre les choix via `query_builder` ou `choices` dans les `FormType` **ET** ajouter une contrainte de validation côté serveur (`#[Assert\Callback]` ou Voter) car un attaquant peut forger le POST sans passer par le HTML. |
| **Suppressions (Zones, Cotes, Photos)** | Appels directs aux routes `POST .../supprimer` | Vérifier l'appartenance hiérarchique complète avant suppression (`$measurement->getZone()->getProject()->getClient()->getCompany() === $user->getCompany()`). |
| **Espace Admin (`/admin`)** | Élévation de privilèges | Vérifier dans `security.yaml` (`access_control`) que `/admin` exige strictement `ROLE_ADMIN` et que les formulaires d'inscription ne permettent jamais d'injecter `roles` via le formulaire. |

---

## 2. Sécurisation de l'Upload de Fichiers (Photos de chantier)

L'upload de fichiers est une porte d'entrée majeure (RCE, XSS stocké, saturation disque).

* **Validation MIME réelle (pas l'extension) :** Ne jamais faire confiance à `getClientOriginalName()`. Utiliser la contrainte Symfony `#[Assert\Image]` (ou `#[Assert\File]`) avec `mimeTypes: ['image/jpeg', 'image/png', 'image/webp']` et `maxSize: '8M'`.
* **Neutralisation des métadonnées et ré-encodage :** Les images peuvent contenir des payloads EXIF malveillants ou des scripts polyglottes. Ré-encoder l'image côté serveur via GD/Imagick lors de l'upload pour détruire tout code caché et supprimer les données GPS sensibles (EXIF) des photos de chantiers.
* **Stockage et exécution :**
  * Vérifier la configuration Nginx/Apache du dossier `public/uploads/photos/` : désactiver impérativement l'interprétation PHP dans ce répertoire (`location ^~ /uploads/ { location ~ \.php$ { deny all; } }`).
  * **Confidentialité des photos :** Déplacer le stockage de `public/uploads/photos/` vers `var/uploads/photos/` (hors `public/`) et servir les fichiers via un contrôleur Symfony protégé par `ProjectVoter::VIEW` (`BinaryFileResponse`).

---

## 3. Authentification, Sessions & Brute-Force

* **Protection Brute-Force (`login_throttling`) :** Activer `login_throttling` dans `config/packages/security.yaml` (`max_attempts: 5`, `interval: '15 minutes'`) sur le firewall principal et le firewall admin (nécessite `symfony/rate-limiter`).
* **Politique de mots de passe :**
  * Appliquer `#[Assert\PasswordStrength(minScore: PasswordStrength::STRENGTH_MEDIUM)]` et `#[Assert\NotCompromisedPassword]` (vérification HaveIBeenPwned via API anonyme) dans `RegistrationFormType` et lors du changement de mot de passe.
  * Vérifier que l'algorithme de hachage dans `security.yaml` est `auto` (bcrypt/argon2id).
* **Durcissement des cookies de session (`framework.yaml`) :**
  * `cookie_secure: auto` (force HTTPS en prod)
  * `cookie_httponly: true` (empêche la lecture du cookie de session via JS / XSS)
  * `cookie_samesite: 'lax'` (ou `'strict'`)
* **Reset de mot de passe :** Si implémenté (`symfonycasts/reset-password-bundle`), vérifier l'expiration courte des tokens (1h max) et l'absence d'énumération d'emails (toujours afficher le même message que l'email existe ou non).

---

## 4. Protection contre les Injections & Failles Web (OWASP Top 10)

* **Protection CSRF :**
  * Vérifier que **toutes** les actions destructrices (`deleteZone`, `deleteMeasurement`, `updateStatus`, suppression de kit/matériau/client) utilisent la méthode `POST` (jamais `GET`) et valident un jeton CSRF unique par entité (`'delete_zone_' . $zone->getId()`).
  * Rejeter avec `403 AccessDeniedException` ou `422 Unprocessable Entity` tout jeton invalide.
* **XSS (Cross-Site Scripting) :**
  * Auditer tous les templates Twig (`.html.twig`) à la recherche du filtre `|raw`. Tout usage de `|raw` sur une donnée saisie par l'utilisateur (`specificities`, `name`, `address`) est une faille XSS critique et doit être supprimé.
* **Injections SQL (DQL) :**
  * Vérifier tous les `createQueryBuilder()` (ex. recherche `q` dans `ProjectController`, `ClientController`, `KitController`) : s'assurer que toutes les entrées utilisateur passent par `->setParameter()` et que les caractères jokers SQL (`%`, `_`) dans `$search` sont échappés (`addcslashes($search, '%_')`) pour éviter les attaques par déni de service sur `LIKE`.
* **Mass Assignment :**
  * Vérifier que tous les `FormType` ont `data_class` défini et n'exposent aucun champ sensible (`id`, `company`, `user`, `roles`, `createdAt`).

---

## 5. En-têtes HTTP de Sécurité & Configuration Production

Configurer les en-têtes HTTP au niveau du reverse proxy (Nginx/Caddy) ou via un `EventSubscriber` Symfony :

| En-tête HTTP | Valeur recommandée | Protection apportée |
| :--- | :--- | :--- |
| `Strict-Transport-Security` | `max-age=31536000; includeSubDomains` | Force le HTTPS (HSTS). |
| `X-Frame-Options` | `DENY` (ou `SAMEORIGIN`) | Empêche le Clickjacking (intégration en iframe). |
| `X-Content-Type-Options` | `nosniff` | Empêche le navigateur de deviner un type MIME exécutable. |
| `Referrer-Policy` | `strict-origin-when-cross-origin` | Évite de fuiter des URLs privées (`/chantiers/42`) vers des sites tiers. |
| `Content-Security-Policy` | `default-src 'self'; img-src 'self' data:; ...` | Bloque l'exécution de scripts inline non autorisés (protection ultime contre XSS). |

### Checklist environnement (`prod`)
* `APP_ENV=prod` et `APP_DEBUG=0` (ne jamais exposer le Profiler Symfony ou les stack traces en production).
* `APP_SECRET` généré aléatoirement (32 octets hexadécimaux) et stocké uniquement dans `.env.local` ou les secrets de l'orchestrateur, jamais commité dans Git.
* Fichiers `.env*` sensibles et clés JWT/API exclus du dépôt Git (`.gitignore`).

---

## 6. Outillage d'Audit Automatisé (CI / Local)

Commandes et vérifications à intégrer dans ton workflow avant chaque merge :

1. **Audit des dépendances Composer (CVE connues) :**
   ```bash
   docker compose exec php composer audit
   ```
2. **Analyse statique du code (PHPStan niveau 6+) :**
   ```bash
   docker compose exec php vendor/bin/phpstan analyse src tests --level=6
   ```
3. **Vérification des permissions fichiers Docker / Linux :**
   * Le conteneur PHP ne doit pas tourner en `root` en production.
   * Les droits sur `var/` doivent être limités à l'utilisateur web (`www-data`), et `src/` / `config/` en lecture seule.
4. **Tests de sécurité automatisés (`tests/Functional/`) :**
   * Ajouter un test systématique pour **chaque** nouvelle route :
     * Test anonyme -> `302` vers `/login`.
     * Test utilisateur d'une autre entreprise -> `403` ou `404`.
     * Test soumission sans token CSRF ou avec mauvais token -> `403` / `422`.