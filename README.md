# Quiz Arena

Plateforme de quiz interactive : 10 catégories, 5 quiz par catégorie, 10 questions par quiz.
Authentification par pseudo et mot de passe haché, moteur de quiz chronométré et classement dynamique des joueurs.

**Anthony PORTE** — Développeur web
[GitHub](https://github.com/ANTHONYDWEME) · [LinkedIn](https://www.linkedin.com/) · contact@exemple.com

---

## Sommaire

- [Aperçu](#aperçu)
- [Stack technique](#stack-technique)
- [Fonctionnalités](#fonctionnalités)
- [Structure du projet](#structure-du-projet)
- [Installation](#installation)
- [Base de données](#base-de-données)
- [Comptes de démonstration](#comptes-de-démonstration)
- [Sécurité](#sécurité)
- [Feuille de route](#feuille-de-route)

---

## Aperçu

| Écran | Description |
|---|---|
| Accueil | Tableau de bord du joueur, progression, accès rapide aux quiz |
| Catégories | Les 10 thématiques avec leur nombre de quiz |
| Quiz | Les 5 quiz d'une catégorie, avec badge de difficulté |
| Jeu | Question à 4 options, chrono, validation immédiate |
| Résultat | Score, correction question par question, explication |
| Classement | Meilleurs scores, rang du joueur connecté |
| Connexion / Inscription | Compte par pseudo, mot de passe haché |

### Captures d'écran

> 📸 **À faire une fois** : crée un dossier `docs/` à la racine du projet,
> enregistre tes captures sous les noms ci-dessous, puis commit.
> Elles s'afficheront automatiquement ici.

| Écran | Fichier attendu |
|---|---|
| Accueil | `docs/01-accueil.png` |
| Catégories | `docs/02-categories.png` |
| Écran de jeu (question + options) | `docs/03-quiz.png` |
| Résultat + graphique | `docs/04-resultat.png` |
| Classement + podium | `docs/05-classement.png` |
| Administration | `docs/06-admin.png` |

Une fois les fichiers ajoutés, remplace cette liste par les images :

```
![Accueil](docs/01-accueil.png)
![Classement](docs/05-classement.png)
```

> 💡 Un recruteur regarde les images **avant** le code : c'est la première
> chose qui donne envie de lire le reste.

---

## Stack technique

| Couche | Technologie |
|---|---|
| Front | HTML5 sémantique, CSS3 (variables, mobile-first), JavaScript vanilla |
| Back | PHP 8 (architecture MVC légère, sans framework) |
| Base | MySQL / MariaDB, `utf8mb4` / InnoDB, accès par **PDO** |
| Environnement | WAMP (Apache + MySQL + PHP) sous Windows |
| Versioning | Git / GitHub |

**Choix assumés :**

- **Aucun framework** : la maîtrise des fondamentaux reste visible (routage, sessions, requêtes SQL).
- **PDO en mode préparé** : protection contre l'injection SQL, sans exception.
- **Séparation MVC** : le modèle parle à la base, la vue affiche, le contrôleur orchestre.

---

## Fonctionnalités

- [x] Modèle de données normalisé (8 tables, contraintes et clés étrangères)
- [x] Jeu de données : 10 catégories, 500 questions
- [x] Connexion PDO sécurisée et page de diagnostic
- [x] Inscription et connexion (`password_hash` / `password_verify`)
- [ ] Sessions sécurisées et jeton CSRF
- [x] Moteur de quiz : tirage aléatoire, chrono, calcul du score
- [x] Écran de correction avec explication par question
- [x] Classement global et par quiz
- [x] Espace administrateur (comptes, rôles, mots de passe)
- [x] Accessibilité (contrastes AA, navigation clavier, `prefers-reduced-motion`)

---

## Structure du projet

```
quiz-arena/
├── index.php                # CONTRÔLEUR FRONTAL : point d'entrée unique
├── .htaccess                # URL propres + blocage des dossiers sensibles
├── assets/
│   ├── css/                 # design-system.css (tokens) + style.css (composants)
│   ├── img/
│   └── js/
├── src/
│   ├── Core/                # Database (PDO), Router, Session, View
│   ├── Controller/          # HomeController, puis Auth / Quiz / Leaderboard
│   ├── Model/               # Utilisateur, Quiz, Question, Partie
│   ├── View/                # layout.php, home.php, 404.php
│   └── routes.php           # table de routage (une ligne = une URL)
├── config/
│   ├── config.example.php   # modèle publiable, sans secret
│   └── config.php           # local, ignoré par Git
├── sql/
│   ├── 01_schema_quiz_arena.sql
│   ├── 02_donnees_quiz_arena.sql
│   └── 03_requetes_quiz_arena.sql
├── storage/logs/            # journaux d'erreurs (non publiés)
├── .gitignore
└── README.md
```

---

## Installation

### Prérequis

- WAMP démarré (Apache + MySQL, icône verte)
- PHP 8.0 minimum (8.4 recommandé)
- Git

### Étapes

1. **Cloner le dépôt dans le dossier web**

   ```bash
   cd C:\wamp64\www
   git clone https://github.com/ANTHONYDWEME/QUIZ-ARENA.git quiz-arena
   ```

2. **Créer la configuration locale**

   ```bash
   cd quiz-arena
   copy config\config.example.php config\config.php
   ```

   Puis renseigner les identifiants MySQL dans `config/config.php`.

3. **Créer la base de données**

   phpMyAdmin → onglet *Importer* → `sql/01_schema_quiz_arena.sql`, puis `sql/02_donnees_quiz_arena.sql`.

4. **Lancer l'application**

   Ouvrir `http://localhost/quiz-arena/` → la page d'accueil doit s'afficher.

   *Si le dossier s'appelle autrement (ex. `quiz`), adapter l'URL : `http://localhost/quiz/`.
   Le code détecte automatiquement le sous-dossier via la constante `BASE_URL`.*

---

## Base de données

Modèle en 3e forme normale, moteur InnoDB, encodage `utf8mb4`.

| Table | Rôle |
|---|---|
| `categorie` | Les 10 thématiques |
| `difficulte` | Facile / Moyen / Difficile, avec pondération des points |
| `utilisateur` | Comptes joueurs et administrateurs |
| `quiz` | 5 quiz par catégorie |
| `question` | 10 questions par quiz + explication |
| `proposition` | 4 options par question, une seule correcte |
| `partie` | Historique des tentatives et des scores |
| `reponse` | Réponse donnée à chaque question (correction détaillée) |

**Règles de gestion principales**

- Le classement retient le **meilleur score par quiz et par utilisateur**.
- Une partie non terminée ne compte pas dans le classement.
- On **désactive** un quiz (`est_actif = 0`) plutôt que de le supprimer : l'historique des joueurs est préservé.
- Le pseudo est unique ; le mot de passe n'est jamais stocké en clair.

---

## Comptes de démonstration

| Pseudo | Rôle | Mot de passe |
|---|---|---|
| `Anthony` | admin | `Demo1234!` |
| `Nova` | joueur | `Demo1234!` |
| `Leo42` | joueur | `Demo1234!` |
| `Maya` | joueur | `Demo1234!` |
| `Tonio` | joueur | `Demo1234!` |

*(comptes de développement uniquement — à supprimer avant toute mise en production)*

---

## Sécurité

| Risque | Mesure mise en place |
|---|---|
| Injection SQL | PDO en requêtes préparées, `ATTR_EMULATE_PREPARES = false` |
| Mots de passe en clair | `password_hash()` / `password_verify()` (bcrypt) |
| XSS | `htmlspecialchars()` sur toute sortie de données |
| CSRF | Jeton de session sur chaque formulaire en écriture |
| Vol de session | `session_regenerate_id()` à la connexion |
| Fuite d'identifiants | `config/config.php` exclu du dépôt via `.gitignore` |
| Énumération de comptes | Message d'erreur identique en cas d'échec de connexion |

---

## Feuille de route

| Étape | Contenu | État |
|---|---|---|
| 1 | Conception : MCD, MLD, wirframes, design system | ✅ |
| 2 | Base de données : schéma, contraintes, jeu de données | ✅ |
| 3 | Connexion PHP ↔ MySQL et diagnostic | ✅ |
| 4 | Authentification et sessions | ✅ |
| 5 | Moteur de quiz et calcul des scores | ✅ |
| 6 | Classement et tableau de bord | ✅ |
| 7 | Accessibilité, finition, documentation de soutenance | ✅ |

---

## Licence

Projet personnel — Anthony PORTE. Tous droits réservés.
