# Standard CI de l'Organisation — Référence Technique

Ce document formalise les règles architecturales et techniques régissant tous les workflows d'Intégration Continue (CI) gérés via `devops-workflows`.

---

## 1. Principes de Sécurité

### A. Moindre Privilège (*Least Privilege*)
* Par défaut, le jeton GitHub Actions (`GITHUB_TOKEN`) doit être restreint en lecture seule :
  ```yaml
  permissions:
    contents: read
  ```
* Aucune permission d'écriture (`write`) globale n'est tolérée dans les workflows réutilisables de CI.
* Si un sous-job a besoin d'écrire (ex: publication d'un rapport ou d'une release future), cette permission doit être déclarée **au niveau du job concerné uniquement**, jamais au niveau racine.

### B. Gestion des Secrets
* Les workflows de CI ne manipulent **aucun secret de production**.
* Aucun mot de passe, jeton d'accès ou clé privée n'est codé en dur dans les workflows.
* Aucun secret n'est transmis via `secrets: inherit` ou `secrets: ...` si les étapes de CI n'en ont pas strictement besoin.

### C. Protection contre les Injections & Supply Chain
* Le déclencheur `pull_request_target` est strictement banni des workflows de validation de code non approuvé. Seul `pull_request` est employé.
* Les actions GitHub tierces utilisées (`actions/checkout`, `shivammathur/setup-php`, `actions/setup-node`, `actions/cache`) sont systématiquement épinglées à leur version majeure stable officielle (`@v4`, `@v2`).

---

## 2. Gestion de la Concurrence

* Tout workflow appelant doit implémenter une politique d'annulation des exécutions obsolètes :
  ```yaml
  concurrency:
    group: ${{ github.workflow }}-${{ github.ref }}
    cancel-in-progress: true
  ```
* Cela garantit que lorsqu'un développeur pousse plusieurs commits d'affilée sur une même branche ou Pull Request, les builds précédents sont immédiatement interrompus, évitant le gaspillage des minutes gratuites et les feedbacks désynchronisés.

---

## 3. Déterminisme et Gestion des Dépendances

* **Interdiction des installations flottantes** : Les commandes `composer update` ou `npm update` sont interdites en CI.
* **Obligation du Lockfile** :
  * Pour PHP : `composer.lock` doit être présent et parfaitement synchronisé avec `composer.json` (vérifié par `composer validate --strict --check-lock`).
  * Pour Node.js : `package-lock.json` doit être présent et respecté via `npm ci`.
* **Drapeaux non-interactifs** : Les outils s'exécutent avec `--prefer-dist --no-interaction --no-progress` pour éviter les blocages de terminal et limiter le bruit dans les logs.

---

## 4. Stratégie de Cache

* **Cible du cache** : Le cache doit cibler le répertoire racine des archives de paquets du gestionnaire (`~/.cache/composer` ou `~/.npm`), et **jamais** les dossiers finaux d'arborescence (`vendor/` ou `node_modules/`).
* **Clé de cache** : La clé est basée sur l'OS du runner et l'empreinte cryptographique SHA-256 du lockfile :
  ```text
  ${{ runner.os }}-<stack>-${{ hashFiles('**/<lockfile>') }}
  ```
* **Clé de restauration (*restore-keys*)** : Un préfixe `${{ runner.os }}-<stack>-` permet de réutiliser un cache partiel même en cas d'ajout ou de mise à jour d'un sous-ensemble de paquets.

---

## 5. Ordonnancement du Pipeline

L'ordre de référence doit concilier logique technique et rapidité de feedback :

1. **Checkout** : Récupération du code source.
2. **Setup Runtime** : Configuration de l'interpréteur (PHP 8.4, Node 22).
3. **Vérification d'intégrité** : Validation du lockfile.
4. **Cache & Installation** : Restauration des dépendances.
5. **Préparation Runtime** : Fichiers `.env`, clés applicatives.
6. **Tests Fonctionnels** : Exécution de la suite de tests (Pest, Jest).
7. **Compilation / Build** : Compilation et vérification TypeScript de l'application NestJS (`npm run build`).
8. **Contrôle Qualité & Forme** : Vérification passive de style et règles de qualité (Pint, ESLint).

> [!IMPORTANT]
> **Règle d'or : Les tests avant le style !**
> Un développeur doit savoir immédiatement si ses fonctionnalités marchent. Une virgule mal placée ou une espace superflue ne doit jamais empêcher la suite de tests de s'exécuter.

---

## 6. Découpage : Éléments Communs vs Spécifiques vs Optionnels

### A. Éléments Communs (Mutualisés)
* Déclencheurs `push` et `pull_request` sur la branche principale.
* Stratégie de concurrence `cancel-in-progress`.
* Bloc `permissions: contents: read`.
* Action `actions/checkout@v4`.
* Arrêt immédiat en cas d'erreur de test ou de validation.

### B. Éléments Spécifiques aux Stacks
* **PHP / Laravel** :
  * Runtime : `shivammathur/setup-php@v2`.
  * Intégrité : `composer validate --strict --check-lock`.
  * Installation : `composer install --prefer-dist --no-interaction --no-progress`.
  * Environnement : `php artisan key:generate`.
  * Tests : `php artisan test`.
  * Qualité : `vendor/bin/pint --test` (avec détection de présence du binaire Pint).
* **Node.js / NestJS** :
  * Runtime : `actions/setup-node@v4` avec `cache: 'npm'`.
  * Intégrité : vérification présence de `package-lock.json`.
  * Installation : `npm ci`.
  * Tests : `npm test` (avec notification explicite si absent).
  * Build : `npm run build` (compilation TypeScript et bundling NestJS).
  * Qualité : `npm run lint` (ESLint, avec notification explicite si absent).

### C. Éléments Optionnels (Non inclus en V1)
* Services de base de données conteneurisés (`services: mysql/postgres`).
* Migrations automatiques de schéma (`php artisan migrate`).
* Compilation de bundles assets frontend (Vite/Webpack).
* Audit de sécurité approfondi (`composer audit`, `npm audit`).
* Rapports de couverture de code (Codecov).
