# DevOps Workflows — Bibliothèque CI Centralisée (V1)

Bibliothèque centralisée de workflows GitHub Actions réutilisables (*Reusable Workflows*) conçue pour standardiser, sécuriser et optimiser l'intégration continue de nos projets.

---

## 1. Rôle du repository

Le repository `devops-workflows` héberge et maintient les pipelines CI standards de l'organisation. 

Plutôt que de dupliquer 50 à 80 lignes de configuration YAML sur chaque microservice ou application, chaque projet consommateur délègue l'exécution de sa CI à un workflow réutilisable via `workflow_call`.

### Avantages clés :
* **Maintenance centralisée** : Une optimisation de cache ou un correctif de sécurité appliqué ici profite immédiatement à tous les repositories consommateurs.
* **Sécurité native** : Application stricte du principe du moindre privilège (`permissions: contents: read`) et absence de secrets partagés non justifiés.
* **Sobriété et vitesse** : Caching automatique des dépendances et annulation des runs obsolètes.

---

## 2. Stacks disponibles (V1)

Cette version 1.0 supporte exclusivement les deux stacks stratégiques de l'organisation :

1. **PHP / Laravel** (`.github/workflows/laravel-ci.yml`) : Support de PHP 8.3/8.4, Composer 2, validation lockfile, cache des archives dist, génération d'environnement de test, tests Pest/PHPUnit et contrôle de style Laravel Pint.
2. **Node.js / NestJS** (`.github/workflows/nestjs-ci.yml`) : Support de Node.js (v20/v22 LTS), npm avec lockfile obligatoire, cache npm, tests Jest/Vitest, compilation TypeScript et build applicatif via `npm run build`, et contrôle de code ESLint.

---

## 3. Philosophie et Principes

* **KISS (*Keep It Simple, Stupid*)** : Workflows lisibles, concis, sans conteneurs ou bases de données fantômes si le projet n'en a pas besoin.
* **Moindre Privilège (*Least Privilege*)** : Aucun accès en écriture accordé globalement.
* **Déterminisme** : Installation stricte depuis les fichiers de verrouillage (`composer.lock`, `package-lock.json`).
* **Feedback Rapide** : Les tests fonctionnels s'exécutent **avant** les contrôles cosmétiques de style.
* **Adaptabilité & Transparence** : Les commandes exploitent les scripts définis dans le projet et émettent des notifications explicites en cas d'étape ignorée, sans masquage silencieux.

---

## 4. Workflows disponibles et Paramètres (Inputs)

### A. Laravel CI (`.github/workflows/laravel-ci.yml`)
* **Chemin** : `.github/workflows/laravel-ci.yml`
* **Trigger** : `workflow_call`
* **Inputs** :
  * `php-version` *(string, optionnel, défaut : `'8.4'`)* : Version de PHP à configurer.
  * `run-pint` *(boolean, optionnel, défaut : `true`)* : Activer ou désactiver la vérification de style Pint.

### B. NestJS CI (`.github/workflows/nestjs-ci.yml`)
* **Chemin** : `.github/workflows/nestjs-ci.yml`
* **Trigger** : `workflow_call`
* **Inputs** :
  * `node-version` *(string, optionnel, défaut : `'22'`)* : Version de Node.js à configurer (LTS).

---

## 5. Exemples minimaux d'utilisation

Dans chaque repository consommateur, créez simplement un fichier `.github/workflows/ci.yml`.

> [!NOTE]
> Remplacez `OWNER` par le nom réel de votre organisation ou utilisateur GitHub hébergeant `devops-workflows`.

### Exemple Laravel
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
    name: Laravel CI
    uses: OWNER/devops-workflows/.github/workflows/laravel-ci.yml@v1
    with:
      php-version: '8.4'
      run-pint: true
```

### Exemple NestJS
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
    name: NestJS CI
    uses: OWNER/devops-workflows/.github/workflows/nestjs-ci.yml@v1
    with:
      node-version: '22'
```

---

## 6. Stratégie de Versionnement

Nous suivons les principes du Versionnement Sémantique (*SemVer*) :

* **Tags stables complets** : `v1.0.0`, `v1.1.0`, etc.
* **Alias majeur mobile** : `v1` (pointe toujours vers la dernière version mineure ou patch rétro-compatible de la branche v1).
* **Règles d'évolution** :
  * `PATCH` : Correction de bug, mise à jour de dépendance d'action mineure sans rupture.
  * `MINOR` : Ajout d'un nouvel input optionnel avec valeur par défaut, nouvelle stack supportée.
  * `MAJOR` : Suppression d'un input, renommage obligatoire, changement cassant d'exigence.

*(Remarque : aucun tag n'est encore publié, la V1 est en phase de validation avant release).*

---

## 7. Limites actuelles de la V1

1. **Mono-services sans conteneurs** : Pas de provisionnement de conteneurs de bases de données (MySQL, PostgreSQL, Redis) en arrière-plan. Les tests doivent fonctionner avec des bases mémoire (SQLite), des fakes ou des mocks.
2. **Aucun déploiement** : La bibliothèque gère exclusivement l'intégration continue (validation, tests, build, lint). Les déploiements (CD) feront l'objet de workflows dédiés distincts.
3. **Deux stacks uniquement** : Seules les stacks PHP/Laravel et Node.js/NestJS sont prises en charge.

---

## 8. Documentation complémentaire

* [Standard CI détaillé](docs/standard-ci.md) : Définition formelle des règles architecturales, de sécurité et d'ordonnancement.
* [Guide d'intégration & Dépannage](docs/usage.md) : Guide pas-à-pas pour les développeurs intégrant un workflow sur un nouveau projet.
