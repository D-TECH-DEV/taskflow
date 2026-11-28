# Guide d'Intégration & Dépannage

Ce guide pas-à-pas explique comment connecter une application existante ou nouvelle (Laravel ou NestJS) aux workflows centralisés de `devops-workflows`.

---

## Étape 1 : Préparer le repository consommateur

Avant d'ajouter la CI, assurez-vous que votre projet est configuré selon les standards minimaux de l'organisation :

* Le code source doit être versionné sous Git.
* La branche principale par défaut doit être `main`.
* L'application doit pouvoir exécuter ses tests en local de manière autonome sans dépendance à un service externe actif.

---

## Étape 2 : Vérifier les fichiers requis

### Pour une application Laravel :
1. `composer.json` et `composer.lock` présents et synchronisés (testez via `composer validate --strict --check-lock`).
2. `.env.example` présent à la racine.
3. Suite de tests fonctionnelle via `php artisan test`.
4. Configuration `phpunit.xml` utilisant une base en mémoire (`DB_CONNECTION=null` ou `sqlite :memory:`).
5. Outil de formatage `laravel/pint` configuré dans `require-dev`.

### Pour une application NestJS :
1. `package.json` et `package-lock.json` présents et synchronisés.
2. Scripts présents dans `package.json` :
   * `"test"` : lance la suite de tests (ex: `jest`).
   * `"build"` : compile le projet TypeScript (ex: `nest build`).
   * `"lint"` *(optionnel mais recommandé)* : analyse de code (ex: `eslint "{src,apps,libs,test}/**/*.ts"`).
3. `tsconfig.json` présent à la racine pour la validation TypeScript.

---

## Étape 3 : Créer le fichier de workflow local

Dans votre repository consommateur, créez l'arborescence et le fichier suivant :

```bash
mkdir -p .github/workflows
touch .github/workflows/ci.yml
```

---

## Étape 4 : Déclarer l'appel au workflow central

Copiez l'un des modèles ci-dessous dans votre fichier `.github/workflows/ci.yml`.

> [!IMPORTANT]
> Remplacez `OWNER` par le nom de l'organisation ou de l'utilisateur GitHub qui héberge `devops-workflows`.

### Cas A : Application Laravel

```yaml
name: CI

on:
  push:
    branches: [ "main" ]
  pull_request:
    branches: [ "main" ]

concurrency:
  group: ${{ github.workflow }}-${{ github.ref }}
  cancel-in-progress: true

permissions:
  contents: read

jobs:
  ci:
    name: Laravel CI Pipeline
    uses: OWNER/devops-workflows/.github/workflows/laravel-ci.yml@v1
    with:
      php-version: '8.4'
      run-pint: true
```

### Cas B : Application NestJS

```yaml
name: CI

on:
  push:
    branches: [ "main" ]
  pull_request:
    branches: [ "main" ]

concurrency:
  group: ${{ github.workflow }}-${{ github.ref }}
  cancel-in-progress: true

permissions:
  contents: read

jobs:
  ci:
    name: NestJS CI Pipeline
    uses: OWNER/devops-workflows/.github/workflows/nestjs-ci.yml@v1
    with:
      node-version: '22'
```

---

## Étape 5 : Choisir la version du workflow

Lors de l'appel d'un workflow réutilisable (`uses:`), vous devez toujours cibler une version explicite :

| Référence | Utilisation recommandée | Comportement |
| :--- | :--- | :--- |
| `@v1` | **Recommandé en production** | Bénéficie automatiquement de toutes les améliorations et correctifs non cassants de la V1. |
| `@v1.0.0` | **Pour un verrouillage absolu** | Fige le pipeline à une release précise. Aucune mise à jour automatique. |
| `@main` | **Uniquement pour le développement** | Pointe vers la branche de développement active. À éviter en production. |

---

## Étape 6 : Comprendre les logs d'exécution

Lorsque la CI tourne sur GitHub Actions :

1. Rendez-vous dans l'onglet **Actions** de votre repository consommateur.
2. Cliquez sur l'exécution en cours.
3. Vous observerez le job délégué au workflow centralisé avec chaque étape détaillée :
   * `Setup PHP / Node.js` : configuration du runtime.
   * `Cache dependencies` : affiche `Cache restored successfully` ou `Cache not found`.
   * `Install dependencies` : détails des paquets installés.
   * `Run automated tests` : résumé vert/rouge de vos tests unitaires et fonctionnels.
   * `Check code style` : rapport de Pint ou ESLint.

---

## Étape 7 : Dépannage des erreurs courantes

### Erreur 1 : `package-lock.json is missing` (NestJS)
* **Symptôme** : L'étape d'installation échoue avec l'erreur `package-lock.json is missing`.
* **Cause** : `npm ci` exige impérativement un fichier de verrouillage pour garantir des builds reproductibles.
* **Solution** : Générez le lockfile en local via `npm install` et commitez `package-lock.json`.

### Erreur 2 : `composer.lock is not up to date` (Laravel)
* **Symptôme** : L'étape `Validate Composer files` échoue en retournant que `composer.lock` n'est pas synchronisé.
* **Cause** : `composer.json` a été édité sans exécuter `composer update --lock`.
* **Solution** : Lancez localement `composer update --lock` pour resynchroniser le lockfile sans mettre à jour les paquets, puis commitez.

### Erreur 3 : Échec de l'étape `Check code style (Pint)` (Laravel)
* **Symptôme** : Les tests Pest passent avec succès, mais le pipeline échoue à l'étape Pint.
* **Cause** : Des fichiers du projet ne respectent pas les conventions PSR-12 / Laravel.
* **Solution** : Exécutez localement `vendor/bin/pint` pour formater automatiquement les fichiers, vérifiez le diff et commitez les modifications. Si vous souhaitez temporairement ignorer Pint pendant une refonte, passez `run-pint: false` dans votre workflow local.

### Erreur 4 : Erreur 404 ou `workflow not found` lors de l'appel
* **Symptôme** : GitHub Actions indique qu'il ne trouve pas le workflow réutilisable.
* **Cause** : Le nom d'organisation `OWNER` est erroné, le repository `devops-workflows` est privé et n'autorise pas l'accès aux workflows réutilisables, ou le tag `@v1` n'existe pas encore.
* **Solution** : Vérifiez le chemin, assurez-vous que `devops-workflows` autorise l'accès (paramètre *Actions > General > Access* dans GitHub) et pointez vers une référence valide.
