# 📘 Documentation technique — Quiz Arena

Tout ce qu'il faut savoir pour expliquer le code, les outils, les requêtes SQL
et la sécurité — avec les extraits réels du projet.

---

# 1. Vue d'ensemble

## Le parcours d'une requête

```
Navigateur
   │  GET /categories/bases-de-donnees
   ▼
Apache (WAMP)
   │  .htaccess : le fichier n'existe pas → on passe par index.php
   ▼
index.php  (CONTRÔLEUR FRONTAL)
   │  1. charge config/config.php
   │  2. active l'autoload
   │  3. démarre la session
   │  4. charge la table de routage
   │  5. calcule le chemin demandé
   ▼
Router  →  CategorieController::show('bases-de-donnees')
   │  demande les données au modèle
   ▼
Model\Quiz::parCategorie()  →  PDO  →  MySQL
   │  renvoie un tableau PHP
   ▼
View::render('categories/show', [...])
   │  la vue est capturée puis insérée dans layout.php
   ▼
HTML renvoyé au navigateur
```

> **À dire au jury** : « Une seule porte d'entrée, `index.php`. Tout passe par là :
> la sécurité, les sessions, les erreurs. Impossible d'oublier une page. »

## Les dossiers

| Dossier | Rôle | Exemple |
|---|---|---|
| `index.php` | Contrôleur frontal | Point d'entrée unique |
| `src/Core/` | Le moteur | `Database`, `Router`, `Session`, `Csrf`, `Auth`, `View` |
| `src/Model/` | **Le SQL uniquement** | `Categorie`, `Quiz`, `Question`, `Partie`, `Utilisateur`, `Classement` |
| `src/Controller/` | **La logique** | `Home`, `Auth`, `Categorie`, `Quiz`, `Leaderboard`, `Admin` |
| `src/View/` | **Le HTML uniquement** | `layout.php`, `home.php`, `quiz/play.php` |
| `assets/` | CSS et JS | 6 feuilles + 1 script |
| `config/` | Identifiants (**hors Git**) | `config.php`, `config.example.php` |
| `sql/` | Scripts de base | 5 fichiers |

---

# 2. Les outils utilisés

| Outil | Version | Pourquoi ce choix |
|---|---|---|
| **PHP 8** | 8.4 | Langage imposé par le TP ; orienté objet, typé |
| **MySQL** | 8.0.30 | Base relationnelle : contraintes, clés étrangères, jointures |
| **PDO** | natif | Interface unique vers MySQL, **requêtes préparées** |
| **HTML5 / CSS3** | — | Sémantique + design system en variables |
| **JavaScript** | vanilla | Uniquement le chrono et l'envoi immédiat |
| **Git / GitHub** | — | Historique et publication |
| **WAMP** | — | Apache + MySQL + PHP en local |
| **phpMyAdmin** | — | Administration de la base |

**Aucune dépendance externe** : ni Composer, ni framework, ni bibliothèque JS.
Le projet tourne avec un simple WAMP.

---

# 3. L'architecture MVC

## 3.1 Le contrôleur frontal — `index.php`

```php
define('BASE_PATH', __DIR__);
$config = require BASE_PATH . '/config/config.php';

if (($config['app']['debug'] ?? false) === true) {
    ini_set('display_errors', '1');
} else {
    ini_set('display_errors', '0');
    ini_set('error_log', BASE_PATH . '/storage/logs/php-error.log');
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) { return; }
    $relative = substr($class, strlen($prefix));
    $file = BASE_PATH . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) { require $file; }
});

App\Core\Session::start();
require BASE_PATH . '/src/routes.php';
$router->dispatch($_SERVER['REQUEST_METHOD'], $uri);
```

> **À expliquer** : les 5 responsabilités sont séparées. La configuration, les
> erreurs, le chargement des classes, la session, puis le routage.

## 3.2 L'autoload

Sans autoload, il faudrait écrire `require` pour chaque classe. Ici, une règle
suffit : **le nom de la classe indique son fichier**.

```
App\Core\Database   →   src/Core/Database.php
App\Model\Quiz      →   src/Model/Quiz.php
```

C'est la norme **PSR-4**, réimplémentée en 8 lignes (pas besoin de Composer).

## 3.3 Le routeur avec paramètres

```php
$router->get('/categories/{slug}', [CategorieController::class, 'show']);
```

Le routeur compile ce chemin en expression régulière **une seule fois** :

```php
private static function compile(string $path, callable|array $handler): array
{
    // '/categories/{slug}'  ->  #^/categories/([^/]+)$#
    $regex .= preg_quote($texteFixe, '#');   // échappe les caractères spéciaux
    $regex .= '([^/]+)';                      // capture le paramètre
}
```

Puis, à chaque requête, il parcourt la table et appelle la bonne méthode :

```php
CategorieController::show('bases-de-donnees')
```

> **Pourquoi `preg_quote()` ?** Un chemin contenant `.` ou `-` casserait
> l'expression régulière s'il n'était pas échappé.

## 3.4 Qui fait quoi

| Couche | Interdit | Autorisé |
|---|---|---|
| **Modèle** | HTML | SQL, PDO |
| **Vue** | SQL | HTML, échappement |
| **Contrôleur** | SQL, HTML | Logique, appels au modèle, rendu |

**Exemple concret** (`CategorieController::show`) :

```php
$categorie = self::trouverCategorie($slug);   // 1. on cherche
if ($categorie === null) { /* 404 */ }         // 2. on décide
$quiz = Quiz::parCategorie($categorie['nom']); // 3. on demande les données
View::render('categories/show', [...]);        // 4. on affiche
```

---

# 4. La base de données

## 4.1 Les 6 tables

| Table | Contenu | Volume |
|---|---|---|
| `categorie` *(logique)* | 10 thématiques (colonne texte de `quiz`) | 10 |
| `quiz` | Les quiz, leur catégorie et leur difficulté | 50 |
| `question` | Les questions + explication | 500 |
| `proposition` | Les 4 réponses par question | 2 000 |
| `utilisateur` | Comptes (pseudo, hash, rôle) | variable |
| `partie` | Une tentative : score, durée, date | variable |
| `reponse` | Le détail question par question | variable |

## 4.2 Le schéma relationnel

```
utilisateur (1) ──< (N) partie (N) >── (1) quiz (1) ──< (N) question (1) ──< (N) proposition
                                                              │
                                              reponse (N) >───┘
                                                 │
                                                 └──> (1) proposition
```

## 4.3 Les contraintes utilisées

| Contrainte | Exemple | Ce que ça garantit |
|---|---|---|
| `PRIMARY KEY` | `id` | Unicité de chaque ligne |
| `FOREIGN KEY` | `proposition.id_question → question.id` | Pas de réponse orpheline |
| `ON DELETE CASCADE` | `question → proposition` | Supprimer un quiz supprime ses questions |
| `ON DELETE RESTRICT` | `partie.id_quiz` | Impossible de supprimer un quiz déjà joué |
| `UNIQUE` | `utilisateur.pseudo` | Pas deux fois le même pseudo |
| `UNIQUE (id_partie, id_question)` | `reponse` | Une seule réponse par question |
| `CHECK` | `est_correcte IN (0,1)` | Valeur binaire uniquement |

> **À dire** : « Les clés étrangères protègent l'intégrité même si le code PHP
> a un bug : la base refuse une donnée incohérente. »

---

# 5. Les requêtes SQL, une par une

| Fichier | Méthode | Requête | Notion illustrée |
|---|---|---|---|
| `Categorie` | `toutes()` | `SELECT categorie, COUNT(*) ... GROUP BY` | Agrégation |
| `Categorie` | `statistiques()` | 3 sous-requêtes dans un `SELECT` | Sous-requête scalaire |
| `Quiz` | `parCategorie()` | `LEFT JOIN` + `COUNT` + `GROUP BY` | Jointure + agrégat |
| `Question` | `tirerIds()` | `ORDER BY RAND() LIMIT 10` | Tirage aléatoire |
| `Question` | `verifier()` | 2 `SELECT ... WHERE id = :param` | Requête préparée |
| `Partie` | `creer()` | `INSERT INTO partie ...` | Insertion |
| `Partie` | `enregistrerReponse()` | `INSERT ... ON DUPLICATE KEY UPDATE` | Upsert |
| `Partie` | `terminer()` | `UPDATE` + sous-requête `COUNT` | Calcul serveur |
| `Classement` | `general()` | `SUM(MAX(score))` imbriqué | Double agrégation |
| `Classement` | `parQuiz()` | `GROUP BY` + `ORDER BY` | Classement |
| `Administration` | `tousLesUtilisateurs()` | `LEFT JOIN` + agrégats | Liste avec compteurs |

## 5.1 Une agrégation simple — les catégories

```sql
SELECT categorie AS nom, COUNT(*) AS nb_quiz
FROM quiz
GROUP BY categorie
```

> « `GROUP BY` regroupe les lignes par catégorie, `COUNT(*)` compte combien
> il y a de quiz dans chaque groupe. »

## 5.2 Une jointure — les quiz d'une catégorie

```sql
SELECT z.id, z.titre, z.difficulte, COUNT(q.id) AS nb_questions
FROM quiz z
LEFT JOIN question q ON q.id_quiz = z.id
WHERE z.categorie = :categorie
GROUP BY z.id, z.titre, z.difficulte
ORDER BY z.difficulte, z.titre
```

> « `LEFT JOIN` garde les quiz même s'ils n'ont aucune question : le compte
> serait alors 0 au lieu de disparaître. »

## 5.3 Le tirage aléatoire

```php
$sql = 'SELECT id FROM question WHERE id_quiz = :quiz ORDER BY RAND() LIMIT ' . (int) $nombre;
```

> « `ORDER BY RAND()` mélange les lignes, `LIMIT 10` en garde dix.
> **`(int)` sur `$nombre`** : `LIMIT` n'accepte pas de paramètre lié en PDO,
> donc je force un entier pour éviter toute injection. »

## 5.4 Le calcul du score — côté serveur

```sql
UPDATE partie p
SET p.score = (
        SELECT COUNT(*) FROM reponse r
        WHERE r.id_partie = p.id AND r.est_correcte = 1
    ),
    p.duree_secondes = :duree
WHERE p.id = :id
```

> « Le score n'est pas envoyé par le navigateur : il est **compté** par la base
> à partir des réponses enregistrées. Un joueur ne peut pas s'inventer 10/10. »

## 5.5 Le classement — double agrégation

```sql
SELECT u.pseudo,
       SUM(m.score)     AS total,
       COUNT(m.id_quiz) AS quiz_joues,
       MAX(m.score)     AS meilleur
FROM (
    SELECT id_utilisateur, id_quiz, MAX(score) AS score
    FROM partie
    GROUP BY id_utilisateur, id_quiz
) m
JOIN utilisateur u ON u.id = m.id_utilisateur
GROUP BY u.id, u.pseudo
ORDER BY total DESC, meilleur DESC
```

> « La sous-requête prend le **meilleur score par joueur et par quiz**.
> La requête extérieure **additionne** ces maximums. Résultat : rejouer un quiz
> facile ne fait pas monter au classement. »

## 5.6 L'upsert — enregistrer une réponse

```sql
INSERT INTO reponse (id_partie, id_question, id_proposition, est_correcte, temps_reponse_ms)
VALUES (:partie, :question, :proposition, :correcte, :temps)
ON DUPLICATE KEY UPDATE
    id_proposition = VALUES(id_proposition),
    est_correcte   = VALUES(est_correcte)
```

> « Si la ligne existe déjà (contrainte `UNIQUE` sur le couple), elle est mise
> à jour au lieu de provoquer une erreur. »

---

# 6. La sécurité — 7 mesures

## 6.1 Injection SQL

**Le risque** : si on colle une variable dans la requête, l'utilisateur peut
écrire du SQL à la place d'une valeur.

```php
// ❌ JAMAIS
$pdo->query("SELECT * FROM utilisateur WHERE pseudo = '$pseudo'");
// pseudo = "' OR 1=1 --"  →  toute la table est renvoyée

// ✅ TOUJOURS
$requete = $pdo->prepare('SELECT * FROM utilisateur WHERE pseudo = :pseudo');
$requete->execute(['pseudo' => $pseudo]);
```

**Renfort** dans `Database.php` :

```php
PDO::ATTR_EMULATE_PREPARES => false,
```

> « Sans cette option, PDO simule les requêtes préparées côté PHP : la protection
> est moins solide. Avec `false`, c'est **MySQL** qui reçoit la requête et les
> paramètres séparément. »

## 6.2 XSS (injection de script)

```php
public static function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
```

Utilisé dans **toutes** les vues : `<?= View::e($utilisateur['pseudo']) ?>`

> « Un pseudo `<script>alert(1)</script>` s'affiche comme du texte, il n'est
> pas exécuté par le navigateur. »

## 6.3 CSRF (formulaire rejoué depuis un autre site)

```php
// Dans chaque formulaire
<?= Csrf::champ() ?>

// À la réception
public static function verifier(mixed $jetonRecu): bool
{
    $attendu = $_SESSION[self::CLE_SESSION] ?? '';
    return hash_equals($attendu, $jetonRecu);
}
```

> « `hash_equals()` compare en temps constant : impossible de deviner le jeton
> en mesurant le temps de réponse. Et la **déconnexion est en POST** pour cette
> raison : un lien GET pourrait être déclenché par une balise `<img>` distante. »

## 6.4 Mots de passe

```php
$hash = password_hash($motDePasse, PASSWORD_DEFAULT);   // création
password_verify($mdp, $utilisateur['mot_de_passe_hash']); // vérification
password_needs_rehash($hash, PASSWORD_DEFAULT);           // mise à niveau
```

> « On ne stocke **jamais** le mot de passe, même chiffré : un chiffrement est
> réversible, un hachage ne l'est pas. Bcrypt est lent par conception, ce qui
> rend les attaques par force brute inefficaces. »

## 6.5 Sessions

```php
session_set_cookie_params([
    'httponly' => true,    // invisible pour JavaScript (anti-XSS)
    'samesite' => 'Lax',   // non envoyé depuis un site tiers (anti-CSRF)
    'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
```

Et à la connexion :

```php
Session::regenerate();   // session_regenerate_id(true)
```

> « Sans cette régénération, un identifiant volé **avant** la connexion
> deviendrait valide **après** (fixation de session). »

## 6.6 Anti-triche au quiz

| Niveau | Mise en œuvre |
|---|---|
| 1. La bonne réponse ne part jamais dans le HTML | `Question::propositions()` ne sélectionne que `id` et `libelle` |
| 2. Le serveur revérifie l'appartenance | `WHERE id = :prop AND id_question = :question` |
| 3. Le score est calculé en base | `COUNT(*)` sur la table `reponse` |
| 4. Le temps est contrôlé côté serveur | `time() - debut_question > 45` → réponse refusée |

## 6.7 Fichiers sensibles

```apache
RewriteRule ^(src|config|sql|storage)/ - [F,L]
```

> « Sans ça, `http://localhost/quiz-arena/config/config.php` afficherait le mot
> de passe MySQL dans le navigateur. Test à faire devant le jury : la page doit
> renvoyer **403 Forbidden**. »

Et dans Git : `config/config.php` est dans `.gitignore`. **Vérifié** :
`git ls-files | findstr config` ne renvoie que `config/config.example.php`.

---

# 7. Le design system

## 7.1 Des tokens, pas des couleurs en dur

```css
:root {
    --bg:          #07080F;
    --violet:      #7C5CFF;
    --violet-btn:  #7150F5;
    --turquoise:   #2DE2C5;
    --text:        #F4F5FA;
}
```

> « Aucune couleur n'est écrite en dur dans les composants. Changer de thème =
> modifier un seul fichier. »

## 7.2 Des contrastes mesurés, pas choisis

| Paire | Ratio | Norme |
|---|---|---|
| Texte / fond | **18,36:1** | AAA (7:1) |
| Blanc / bouton violet | **4,63:1** | AA (4,5:1) |
| Bordure de champ / carte | **3,78:1** | AA composant (3:1) |

> « Le violet d'origine `#7C5CFF` donnait 3,99:1 avec du texte blanc : **sous le
> seuil AA**. Je l'ai assombri en `#7150F5` pour atteindre 4,63:1. C'est un
> calcul, pas un avis. »

## 7.3 Responsive

| Point de rupture | Cible | Adaptation |
|---|---|---|
| 860 px | Tablette | Menu passe en seconde ligne |
| 560 px | Mobile large | Tableaux, podium, options |
| 480 px | Mobile | Boutons pleine largeur |
| 400 px | Petit mobile | Podium compact, graphique réduit |

> « Les tableaux défilent **dans leur conteneur**, jamais la page : c'est ce qui
> garantit l'absence de barre de défilement horizontale. »

## 7.4 Animations performantes

> « On n'anime que `transform` et `opacity` : ces propriétés sont gérées par le
> GPU. Animer `width` ou `margin` forcerait un recalcul de la mise en page à
> chaque image (saccades). Et tout est désactivé si l'utilisateur a coché
> "réduire les animations". »

---

# 8. Le JavaScript

Le projet contient **un seul fichier**, `assets/js/quiz.js`, ~60 lignes, pour deux
comportements :

1. **Le compte à rebours** — affichage et envoi automatique à 0
2. **L'envoi immédiat** — un clic sur une option soumet le formulaire

> « Le JavaScript n'est **pas indispensable** : sans lui, un bouton "Valider"
> apparaît dans `<noscript>`. C'est le principe de **dégradation gracieuse** :
> l'application fonctionne, elle est juste un peu moins fluide. »

**Et surtout** : le chrono JavaScript n'est qu'un affichage. Le vrai contrôle est
côté PHP (`time() - debut_question`). Modifier le compteur dans le navigateur ne
donne aucun temps supplémentaire.

---

# 9. Le flux d'une partie (à savoir raconter)

```
1. GET /quiz/12
   └─ aucune session → on démarre :
      • tirage de 10 questions au hasard
      • INSERT dans partie (score = 0)
      • session : {id_partie, questions[], index: 0, reponses[]}

2. Le serveur affiche la question[0] avec ses 4 propositions
   (sans la bonne réponse)

3. POST /quiz/12/repondre  {proposition_id}
   └─ vérification CSRF
   └─ le temps est-il écoulé ? (> 45 s → réponse refusée)
   └─ Question::verifier() → la proposition appartient-elle à la question ?
   └─ INSERT dans reponse (avec est_correcte lu en base)
   └─ session : reponses[questionId] = {...}
   └─ REDIRECTION vers /quiz/12   (POST-Redirect-GET)

4. GET /quiz/12  → la question s'affiche VERROUILLÉE :
   ✓ vert sur la bonne, ✗ rouge sur la mauvaise, + explication
   Bouton « Question suivante »

5. POST /quiz/12/suivant → index+1 → question suivante
   À la 10ᵉ : Partie::terminer() (score calculé en base) → /resultat/{id}

6. GET /resultat/{id} → score, graphique, tableau, mention
```

**Pourquoi POST-Redirect-GET ?** Si l'utilisateur rafraîchit après avoir répondu,
le navigateur rejouerait le POST. Avec la redirection, il rejoue un GET : aucune
réponse n'est enregistrée deux fois (la contrainte `UNIQUE` est la ceinture de
sécurité supplémentaire).

---

# 10. Lexique pour le jury

| Terme | Définition courte |
|---|---|
| **MVC** | Séparer les données (Model), l'affichage (View) et la logique (Controller) |
| **Front controller** | Un seul fichier d'entrée par lequel passent toutes les requêtes |
| **Autoload** | Charger une classe automatiquement quand on l'utilise |
| **PDO** | Interface PHP vers les bases de données, avec requêtes préparées |
| **Requête préparée** | Le SQL et les valeurs voyagent séparément : pas d'injection possible |
| **CSRF** | Forcer un utilisateur connecté à valider une action sans le vouloir |
| **XSS** | Injecter du script dans une page vue par d'autres |
| **Hachage** | Transformation irréversible (bcrypt) — on ne peut pas revenir au mot de passe |
| **Session** | Données conservées côté serveur, liées à un cookie |
| **POST-Redirect-GET** | Rediriger après un POST pour éviter le double envoi |
| **MCD / MLD** | Modèle conceptuel (entités) / modèle logique (tables) |
| **Token de design** | Variable CSS qui centralise une valeur (couleur, espacement) |

---

# 11. Les 5 chiffres à retenir

| Chiffre | Quoi |
|---|---|
| **76** | Fichiers |
| **6** | Tables MySQL |
| **500** | Questions (50 quiz × 10) |
| **2 000** | Propositions (500 × 4) |
| **7** | Commits |
