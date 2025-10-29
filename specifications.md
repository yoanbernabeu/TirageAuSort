# 🎯 Résumé exécutable pour Agent de Code IA (Version simplifiée — Tests unitaires uniquement)

**Contexte** : Application Symfony (PHP 8.4, Symfony 7+) pour tirage au sort public à partir de deux CSV en entrée, sans base de données. **Pas d’upload** : les fichiers sont lus dans un **répertoire convenu**. **Persistance = 3 CSV uniquement** : `participants.csv`, `lots.csv`, `winners.csv` (généré).  

**Exigences principales**
- Tirage par lot avec quantité.
- Un email ne peut gagner **qu’un seul lot** (règle stricte).
- RNG **déterministe et vérifiable** (seed dans `winners.csv`).
- **Animation ≥ 15 s**, visuellement marquante.
- **Aucun framework JS** (Vanilla JS + Stimulus autorisé via Symfony UX).
- **Pas de base de données**, tout est dérivé ou persisté via les CSV.
- **Uniquement des tests unitaires**, à vocation pédagogique.

**Important :** Chaque service et méthode doit être **commenté en français** de façon **pédagogique**. Les commentaires doivent expliquer les algorithmes, les choix techniques, et le but de chaque méthode.

---

# 1) Structure générale du projet

```
src/
  Controller/
    ControlController.php
    PublicController.php
  Service/
    CsvReader.php
    Drbg.php
    DrawEngine.php
    WinnersFile.php
  DTO/
    Participant.php
    Lot.php
    Winner.php
  Tests/
    Service/
      CsvReaderTest.php
      DrbgTest.php
      DrawEngineTest.php
      WinnersFileTest.php
assets/
  js/slot.js
  js/confetti.js
```

---

# 2) Services à implémenter et à commenter

## CsvReader
- Lecture, validation et canonicalisation des fichiers `participants.csv` et `lots.csv`.
- Calcul SHA-256 pour audit.

**Commentaires attendus :**
> Expliquer la logique de validation, les règles sur les doublons, la normalisation des chaînes, et le calcul de hash.

---

## Drbg
- Implémentation d’un **HMAC-DRBG SHA-256** (Deterministic Random Bit Generator) pour garantir un tirage **reproductible** à partir d’une seed.

**Commentaires attendus :**
> Décrire le fonctionnement du générateur pseudo-aléatoire déterministe, pourquoi on utilise HMAC et comment `nextInt(n)` évite les biais statistiques.

---

## DrawEngine
- Sélectionne les gagnants d’un lot via Fisher-Yates.

**Commentaires attendus :**
> Expliquer l’algorithme de Fisher-Yates (shuffle équitable) et comment il garantit une répartition uniforme. Justifier l’utilisation de `random_int()` ou du DRBG.

---

## WinnersFile
- Gère la lecture, l’écriture et la mise à jour de `winners.csv`.
- Écrit les métadonnées (seed, checksums) et les gagnants ligne par ligne.

**Commentaires attendus :**
> Détailler le format `winners.csv`, la logique d’initialisation, la gestion des métadonnées, et comment l’écriture incrémentale garantit la persistance.

---

# 3) Tests unitaires uniquement

Les tests unitaires doivent couvrir **chaque service isolément**, avec des cas simples et reproductibles.

## CsvReaderTest
- Vérifie la lecture correcte d’un CSV valide.
- Détecte les erreurs de format, doublons d’email, et caractères invalides.
- Vérifie que le hash SHA-256 reste stable.

## DrbgTest
- Vérifie que deux instances avec la même seed produisent les mêmes suites.
- Vérifie la distribution uniforme de `nextInt()` (approximation simple).

## DrawEngineTest
- Vérifie que l’algorithme produit des tirages sans doublon.
- Vérifie l’exception si `k > nombre de participants`.
- Vérifie la reproductibilité avec un DRBG fixe.

## WinnersFileTest
- Vérifie la création de `winners.csv` avec les métadonnées.
- Vérifie l’écriture incrémentale et la lecture complète.
- Vérifie la reconstruction correcte des gagnants depuis le fichier.

---

# 4) Directives pour l’Agent de Code

1. **Approche TDD stricte :** écrire les tests avant les implémentations.
2. Après chaque service terminé, **exécuter les tests** et **demander mon feedback** avant de continuer.
3. **Tous les services et méthodes doivent être commentés en français**, avec des explications pédagogiques (but, algorithme, complexité, invariants, pièges potentiels).
4. Ne pas ajouter d’autres couches (pas de DB, pas d’upload, pas de fichiers JSON intermédiaires).
5. L’objectif du code est d’être **compréhensible et auditable**, plus que performant.
6. Laisser le code clair et autoportant (aucune logique cachée, aucune magie Symfony superflue).
7. **À la fin du développement**, outiller le projet avec :
   - **PHP-CS-Fixer** pour le formatage du code et la cohérence PSR-12.
   - **PHPStan niveau 6** pour l’analyse statique et la qualité du typage.

---

# 5) Exemple de commentaire attendu

```php
/**
 * Implémente un tirage aléatoire équitable à l’aide de l’algorithme de Fisher-Yates.
 * Cet algorithme parcourt le tableau des participants de la fin vers le début,
 * et échange chaque élément avec un autre choisi au hasard parmi ceux précédents.
 * Ainsi, chaque permutation possible a la même probabilité.
 *
 * Complexité : O(n)
 * Sécurité : la source aléatoire (DRBG) garantit la reproductibilité du tirage.
 */
public function pickWinners(array $eligible, int $k, Drbg $rng): array {
    // ...
}
```

---

# 6) Étapes de développement (tests unitaires only)

| Étape | Cible | Type de test | Feedback requis |
|--------|--------|---------------|-----------------|
| 0 | Initialisation des dossiers & config | Aucun | ✅ |
| 1 | CsvReader | Unitaires | ✅ |
| 2 | Drbg | Unitaires | ✅ |
| 3 | DrawEngine | Unitaires | ✅ |
| 4 | WinnersFile | Unitaires | ✅ |
| 5 | Intégration minimale (si utile) | Optionnel | ✅ |
| 6 | Outils (PHP-CS-Fixer & PHPStan level 6) | Aucun | ✅ |

---

# 7) Points d’attention
- Aucun email dans le front.
- Tous les fichiers CSV en UTF-8.
- `winners.csv` toujours source de vérité (aucune autre persistance).
- Les tests doivent utiliser des **fichiers temporaires** pour éviter toute altération réelle.

---

# 8) Résumé pour l’agent
> Implémenter les services en suivant les tests unitaires TDD.
> Documenter en français chaque classe, méthode et algorithme.
> Ne pas dépasser le périmètre CSV-only.
> Solliciter mon retour après chaque étape de service validée (tests verts).
> Terminer le projet avec **PHP-CS-Fixer** et **PHPStan level 6** configurés et exécutables via `composer scripts`.

✅ Document prêt à exécution pour un Agent de Code IA.

