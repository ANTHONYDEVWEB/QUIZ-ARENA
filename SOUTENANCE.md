# 🎤 Soutenance — Quiz Arena

Tout ce qu'il faut pour présenter le projet en 10 minutes et répondre aux questions.

---

## 1. Le pitch (30 secondes)

> « Quiz Arena est une application web de quiz techniques. Dix catégories, cinquante quiz,
> cinq cents questions. Un joueur crée son compte, choisit un quiz, répond à dix questions
> chronométrées, obtient une correction expliquée, et se compare aux autres dans un classement.
>
> Techniquement : PHP 8 orienté objet, architecture MVC sans framework, MySQL, et un design
> system CSS maison avec des contrastes vérifiés selon les normes d'accessibilité. »

---

## 2. Script de démonstration (5 minutes)

> ⚠️ **Avant de commencer** : WAMP démarré, navigateur ouvert sur l'accueil,
> connecté avec `alex` / `demo1234`, et **une partie déjà jouée** pour que le classement soit rempli.

### Étape 1 — Accueil (15 s)

**Montrer** : la page d'accueil.

**Dire** :
> « Les chiffres du bandeau — 10 catégories, 50 quiz, 500 questions — ne sont pas écrits
> en dur : ils viennent d'un `SELECT COUNT(*)` sur la base. »

### Étape 2 — Catégories (20 s)

**Cliquer** : *Catégories* → *Bases de données*.

**Dire** :
> « Dix catégories, cinq quiz chacune. Le badge de difficulté vient d'une colonne
> `difficulte` en base, traduite en libellé et en couleur par le modèle. »

### Étape 3 — Le quiz (90 s) ⭐ **le cœur**

**Cliquer** : un quiz → répondre à 2-3 questions.

**Dire pendant le jeu** :
> « Les questions sont tirées au hasard avec `ORDER BY RAND()`. La bonne réponse
> **n'est jamais envoyée au navigateur** : elle reste en base. Quand je clique, le serveur
> vérifie, enregistre ma réponse, puis réaffiche la page avec le vert ou le rouge.
> Impossible de tricher avec F12. »

**Montrer** : l'explication sous la question.

> « Chaque question a une explication pédagogique — c'est ce qui distingue un quiz
> de formation d'un quiz de divertissement. »

### Étape 4 — Résultat (30 s)

**Terminer** le quiz.

**Dire** :
> « Le score est calculé par la base : un `COUNT` sur les réponses correctes.
> Le navigateur ne peut pas m'offrir un 10/10. Le graphique en barres est en CSS pur,
> sans librairie. »

### Étape 5 — Classement (30 s)

**Cliquer** : *Classement*.

**Dire** :
> « Le classement additionne le **meilleur score de chaque joueur sur chaque quiz**.
> Rejouer cinquante fois un quiz facile ne fait pas monter : c'est une requête SQL
> avec une sous-requête et un `MAX` par groupe. »

### Étape 6 — Administration (30 s)

**Cliquer** : *Admin*.

**Dire** :
> « Espace réservé au rôle `admin`. On peut promouvoir un formateur, réinitialiser
> un mot de passe oublié, ou supprimer un compte. Le rôle est relu en base à chaque
> requête : retirer les droits est immédiat. »

### Étape 7 — Le code (60 s)

**Ouvrir dans VS Code** :

1. **L'arborescence** → « MVC : `Model` pour le SQL, `View` pour le HTML, `Controller` pour la logique. »
2. **`src/Core/Database.php`** → « PDO, une seule connexion, `EMULATE_PREPARES = false`. »
3. **`src/Core/Router.php`** → « Un routeur maison qui gère les paramètres d'URL. »
4. **`src/Model/Question.php`** → « Toutes les requêtes sont préparées. »

---

## 3. Les 10 questions probables du jury

### Q1. « Pourquoi pas de framework ? »
> « Le brief laissait le choix. Sans framework, je maîtrise chaque couche : le routage,
> les sessions, l'autoload. Et je peux expliquer chaque ligne. Un framework aurait masqué
> ces mécanismes. »

### Q2. « Comment protégez-vous contre l'injection SQL ? »
> « Toutes les requêtes qui reçoivent une valeur utilisateur passent par `prepare()` avec
> des paramètres nommés. La valeur ne touche jamais la chaîne SQL. J'ai aussi désactivé
> l'émulation : ce sont de vraies requêtes préparées côté MySQL. »

### Q3. « Et le XSS ? »
> « Toute sortie passe par `View::e()`, qui appelle `htmlspecialchars()`. Un pseudo
> contenant `<script>` s'affiche comme du texte, il n'est pas exécuté. »

### Q4. « Le CSRF, concrètement ? »
> « Chaque formulaire en écriture contient un jeton de session. À la réception, je compare
> avec `hash_equals()`. Un site tiers ne peut pas lire mon jeton, donc il ne peut pas
> rejouer mon formulaire. La déconnexion elle-même est en POST pour cette raison. »

### Q5. « Comment sont stockés les mots de passe ? »
> « `password_hash()` en bcrypt, jamais en clair. À la connexion, `password_verify()`.
> Et `password_needs_rehash()` met à jour le condensat si l'algorithme par défaut évolue. »

### Q6. « Comment empêchez-vous la triche au quiz ? »
> « Trois niveaux : la bonne réponse ne part jamais dans le HTML ; le serveur revérifie
> l'appartenance de la proposition à la question ; et le score est recalculé en base à
> partir de la table `reponse`. Le client ne décide de rien. »

### Q7. « Comment fonctionne le classement ? »
> « Une sous-requête prend le `MAX(score)` par couple (joueur, quiz), puis on additionne
> par joueur. C'est la traduction SQL de la règle du jeu. »

### Q8. « Le site est-il accessible ? »
> « Les contrastes sont mesurés, pas choisis à l'œil : le texte principal est à 18:1,
> le blanc sur le violet des boutons à 4,63:1 — au-dessus du seuil AA de 4,5:1.
> Il y a un lien d'évitement, un anneau de focus visible au clavier, et les animations
> respectent `prefers-reduced-motion`. »

### Q9. « Et le responsive ? »
> « Mobile-first avec des points de rupture à 860, 560, 480 et 400 px. Les tableaux
> défilent dans leur conteneur, jamais la page. Les cibles tactiles font au moins 44 px. »

### Q10. « Qu'est-ce qui n'est pas fait ? »
> « Trois choses, assumées : pas de réinitialisation de mot de passe par email
> (pas d'email en base), pas d'interface de création de questions (import SQL),
> et pas de déploiement en production — le guide est écrit mais l'hébergement reste à faire. »

---

## 4. Les choix techniques à défendre

| Choix | Argument |
|---|---|
| **MVC sans framework** | Maîtrise complète, code explicable ligne par ligne |
| **PDO préparé** | Protection de fond, pas un filtre applicatif |
| **Design system en variables CSS** | Un seul fichier pour changer tout le thème |
| **Contrastes mesurés** | Accessibilité réelle, pas déclarative |
| **Score calculé en base** | Le client ne peut pas mentir |
| **POST + redirection** | Rafraîchir ne rejoue jamais une action |
| **Table `reponse`** | Correction détaillée + statistiques |

---

## 5. Ce qu'il faut avoir sous la main

- [ ] WAMP démarré, site ouvert sur l'accueil
- [ ] Connecté avec `alex` / `demo1234`
- [ ] **Une partie déjà jouée** (sinon le classement est vide)
- [ ] phpMyAdmin ouvert sur `quiz_arena` (6 tables)
- [ ] VS Code ouvert sur le projet
- [ ] Le README affiché sur GitHub

---

## 6. Les 3 phrases qui font la différence

1. **« La bonne réponse ne part jamais dans le HTML. »**
   → montre que tu penses sécurité, pas seulement fonctionnel.

2. **« Le score est calculé par la base, pas par le navigateur. »**
   → montre que tu ne fais pas confiance au client.

3. **« J'ai mesuré les contrastes au lieu de les choisir à l'œil. »**
   → montre une démarche professionnelle, pas esthétique.

---

## 7. Si tu as 30 secondes de plus

> « Le projet compte 76 fichiers, 6 tables, 500 questions, et 6 commits qui racontent
> la construction : structure, base de données, authentification, moteur de jeu,
> classement, administration. Chaque étape a été testée avant d'être livrée. »
