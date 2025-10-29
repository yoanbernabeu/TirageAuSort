# 🎯 Tirage au Sort - Application Symfony 7.3

> **Projet pédagogique YouTube** - Développé entièrement par IA (Claude Sonnet 4.5) dans le cadre d'une vidéo sur le **Vibe Coding** par [YoanDev](https://www.youtube.com/@yoandevco).
> 
> ⚠️ **100% généré par IA** : Aucune ligne de code n'a été écrite manuellement.

Application de tirage au sort déterministe et auditable, avec interface web moderne et commande CLI.

## 📋 Caractéristiques

### Fonctionnalités principales
- ✅ **Lecture CSV** : Participants et lots depuis fichiers CSV
- ✅ **Tirage déterministe** : HMAC-DRBG SHA-256 (NIST SP 800-90A)
- ✅ **Algorithme équitable** : Fisher-Yates shuffle sans biais
- ✅ **Persistance CSV** : Résultats avec métadonnées (seed, checksums)
- ✅ **Interface Admin** : Lancement et consultation des résultats
- ✅ **Interface Publique** : Animation visuelle du tirage (≥15s)
- ✅ **Commande CLI** : Exécution via console Symfony
- ✅ **Healthcheck** : Endpoint de monitoring (`/health`)
- ✅ **Tests complets** : 45 tests, 796 assertions
- ✅ **Qualité** : PHPStan niveau 6, PSR-12

### Sécurité & Robustesse
- 🔒 **File locking** : Prévention des race conditions
- 🔒 **Seed cryptographique** : `random_bytes()` (CSPRNG)
- 🔒 **Protection DoS** : Limitations de taille/lignes CSV
- 🔒 **Exceptions typées** : Hiérarchie métier complète
- 🔒 **Logging structuré** : Traçabilité complète (Monolog)
- 🔒 **RGPD** : Emails non exposés sur l'interface publique

## 🏗️ Architecture

### Principe SOLID
Le projet respecte scrupuleusement les principes SOLID avec :
- **Injection de dépendances** : Toutes les dépendances injectées
- **Services métier isolés** : Chaque service a une responsabilité unique
- **Factories** : `DrbgFactory`, `WinnersFileFactory`
- **DTOs immuables** : `readonly` classes pour les données

### DTOs (Data Transfer Objects)
```php
readonly class Participant {
    public function __construct(
        public string $fullName,
        public string $email
    ) {}
}

readonly class Lot {
    public function __construct(
        public string $name,
        public int $quantity
    ) {}
}

readonly class Winner {
    public function __construct(
        public Participant $participant,
        public Lot $lot
    ) {}
}
```

### Services principaux

#### `DrawOrchestrator`
Orchestre le processus complet de tirage :
- Coordination des services (CsvReader, Drbg, DrawEngine, WinnersFile)
- Gestion du file locking (prévention concurrence)
- Génération de seed cryptographiquement sûr
- Logging structuré
- Gestion d'erreurs typées

#### `CsvReader`
Lecture et validation des CSV :
- Validation emails (format, unicité)
- Normalisation données (trim, lowercase)
- Checksums SHA-256 pour audit
- Protection DoS (limite taille/lignes)

#### `Drbg` (Deterministic Random Bit Generator)
Générateur PRNG basé sur HMAC-SHA256 :
- Implémentation NIST SP 800-90A
- Reproductibilité totale (même seed → même résultat)
- Distribution uniforme (rejection sampling)

#### `DrawEngine`
Moteur de tirage avec Fisher-Yates :
- Sélection équitable des gagnants
- Complexité O(n)
- Aucun biais statistique

#### `WinnersFile`
Gestion du fichier de résultats :
- Métadonnées (seed, checksums)
- Écriture incrémentale
- Lecture et reconstruction

### Exceptions métier

Hiérarchie complète pour gestion d'erreurs précise :
```
DrawException (abstract)
├── InvalidCsvException (fichiers CSV invalides)
├── DrawInProgressException (concurrence)
└── InsufficientParticipantsException (pas assez de participants)
```

## 🚀 Installation

### Prérequis
- PHP 8.4+
- Composer
- Symfony CLI (optionnel)

### Installation
```bash
# Clone
git clone https://github.com/yoanbernabeu/TirageAuSort.git
cd TirageAuSort

# Dépendances
composer install

# Configuration
cp .env .env.local
# Éditer .env.local si besoin

# Préparer les données
mkdir -p data
# Copier participants.csv et lots.csv dans data/

# Lancer le serveur
symfony server:start
# ou
php -S 127.0.0.1:8000 -t public
```

## 📖 Utilisation

### Interface Web

**Admin** : `https://127.0.0.1:8000/admin`
- Lancer un nouveau tirage
- Consulter les résultats (avec emails)
- Voir les métadonnées (seed, checksums)
- Supprimer les résultats

**Public** : `https://127.0.0.1:8000/`
- Animation visuelle du tirage (≥15s)
- Affichage des gagnants par lot
- Effets confetti
- **Sans emails** (conforme RGPD)

### Commande CLI

```bash
# Lancer un tirage
php bin/console draw:execute

# Résultat
🎯 Tirage au Sort
=================
 [OK] Tirage effectué avec succès !

📊 Statistiques
 Participants   10
 Lots           5
 Gagnants       9
 Seed           2025-10-29-11-40-07-0ff399bde07d5e68df3eab8fba4f24b5
```

**Cas d'usage CLI :**
- Cron jobs (automatisation quotidienne)
- CI/CD (GitHub Actions, GitLab CI)
- Scripts de déploiement
- Environnements headless

### Healthcheck

```bash
curl https://127.0.0.1:8000/health
```

```json
{
  "status": "ok",
  "timestamp": 1761737831,
  "checks": [
    {"name": "data_directory", "status": "ok"},
    {"name": "csv_files", "status": "ok", "files": {...}},
    {"name": "draw_results", "status": "info", "has_results": true}
  ]
}
```

**Intégrations :**
- Load balancers (AWS ELB, HAProxy)
- Monitoring (Datadog, Prometheus, New Relic)
- Kubernetes (liveness/readiness probes)

## 📁 Structure des fichiers CSV

### `data/participants.csv`
```csv
fullName,email
Jean Dupont,jean.dupont@example.com
Marie Martin,marie.martin@example.com
Pierre Durand,pierre.durand@example.com
```

**Validations :**
- Email valide (RFC 5322)
- Email unique (pas de doublons)
- Normalisation (trim, lowercase)
- Limite : 10 Mo, 100 000 lignes

### `data/lots.csv`
```csv
name,quantity
iPhone 15 Pro,2
MacBook Air,1
Bon d'achat 50€,3
```

**Validations :**
- Quantité entière > 0
- Nom non vide
- Limite : 10 Mo, 100 000 lignes

### `data/winners.csv` (généré)
```csv
# SEED=2025-10-29-11-40-07-0ff399bde07d5e68df3eab8fba4f24b5
# PARTICIPANTS_CHECKSUM=a043bde3daaef2dcce64edf063b5dd169e964a7ad54be697c2bfd76256dad1f7
# LOTS_CHECKSUM=22ddff58f6d9bdffde3debf33906fbfdea113c5f34178aca2867a4177554e804
fullName,email,lotName
Jean Dupont,jean.dupont@example.com,iPhone 15 Pro
Marie Martin,marie.martin@example.com,MacBook Air
```

## 🧪 Tests

### Exécuter les tests

```bash
# Tous les tests
composer test
# ✅ 45 tests, 796 assertions

# Tests d'un service spécifique
./bin/phpunit tests/Service/DrawOrchestratorTest.php
./bin/phpunit tests/Service/CsvReaderTest.php
./bin/phpunit tests/Service/DrbgTest.php
```

### Couverture
- ✅ `CsvReader` : Tests de validation complète
- ✅ `Drbg` : Distribution uniforme, edge cases
- ✅ `DrawEngine` : Fisher-Yates, contraintes
- ✅ `WinnersFile` : I/O, métadonnées
- ✅ `DrawOrchestrator` : Intégration complète

## 🔍 Qualité du code

### Suite complète

```bash
# Tests + PHPStan + CS-Check
composer quality

# Résultats
✅ PHPUnit: 45 tests, 796 assertions
✅ PHPStan: niveau 6, 0 erreur
✅ PHP-CS-Fixer: PSR-12, 0 fichier à corriger
```

### Analyse statique (PHPStan niveau 6)

```bash
composer phpstan
# [OK] No errors
```

### Formatage (PSR-12)

```bash
# Vérifier
composer cs-check

# Corriger
composer cs-fix
```

## 📝 Règles métier

1. **Un email = un gagnant** : Un participant ne peut gagner qu'un seul lot
2. **Tirage déterministe** : Même seed → même résultat
3. **Distribution équitable** : Fisher-Yates (aucun biais)
4. **Traçabilité** : Seed + checksums dans `winners.csv`
5. **Concurrence** : File locking (un seul tirage à la fois)
6. **Audit** : Logs structurés de toutes les opérations

## 🎓 Pédagogie

Le code est **abondamment commenté en français** avec :
- Explications des algorithmes (Fisher-Yates, HMAC-DRBG)
- Justifications des choix techniques
- Complexité algorithmique
- Pièges à éviter
- Standards de sécurité (NIST, ANSSI)

**Exemple :**
```php
/**
 * Génère un nombre aléatoire uniforme dans [0, max).
 * 
 * Utilise le rejection sampling pour garantir l'uniformité :
 * - Génère des bytes aléatoires
 * - Les convertit en entier
 * - Rejette si dans la zone biaisée
 * 
 * Complexité : O(1) en moyenne (≈1.27 tentatives)
 */
public function nextInt(int $max): int
{
    // ...
}
```

## 🛠️ Technologies

| Composant | Version | Usage |
|-----------|---------|-------|
| PHP | 8.4 | Langage principal |
| Symfony | 7.3.5 | Framework web |
| PHPUnit | 12.4.1 | Tests unitaires |
| PHPStan | 2.1 | Analyse statique (niveau 6) |
| PHP-CS-Fixer | 3.89.1 | Formatage PSR-12 |
| AssetMapper | - | Gestion assets (CSS/JS) |
| Monolog | - | Logging structuré |

## 📊 Statistiques finales

| Métrique | Valeur |
|----------|--------|
| **Fichiers créés** | 30+ |
| **Services** | 8 principaux |
| **DTOs** | 3 (readonly) |
| **Exceptions** | 4 métier + 1 base |
| **Controllers** | 3 (Admin, Public, Health) |
| **Commands** | 1 (draw:execute) |
| **Tests** | 45 |
| **Assertions** | 796 |
| **PHPStan** | Niveau 6, 0 erreur |
| **Code Style** | PSR-12 compliant |
| **Lignes de code** | ~3000 (sans tests) |

## 🎥 Vidéo YouTube

Cette application a été développée pour une vidéo pédagogique sur le **Vibe Coding** :
- 🎬 [Voir la vidéo sur YouTube](https://www.youtube.com/@yoandevco)
- 🤖 **100% généré par IA** : Claude Sonnet 4.5 via Cursor
- ⏱️ **Temps de développement** : 1h20 (incluant refactoring)
- 📝 **0 ligne manuelle** : Tout généré par prompts

### Workflow Vibe Coding utilisé
1. **Spécifications** : Cahier des charges détaillé
2. **TDD** : Tests écrits avant implémentation
3. **Itérations** : Refactoring continu
4. **Review** : Optimisations par l'IA (lead dev)
5. **Documentation** : Commentaires pédagogiques

## 🤝 Contribution

Ce projet est à but pédagogique et ne vise pas à recevoir de contributions externes.  
Cependant, vous êtes libre de le forker et de l'adapter à vos besoins !

## 📄 Licence

MIT License - Copyright (c) 2025 Yoan Bernabeu

Voir [LICENSE](LICENSE) pour plus de détails.

---

**Développé avec ❤️ par IA (Claude Sonnet 4.5) pour l'apprentissage** 🎓🤖
