# 🚀 Guide de déploiement — Quiz Arena

Ce document explique comment passer du dossier local (`C:\wamp64\www\PHP\PDO\quiz-arena`)
à une version en ligne, accessible par ton formateur et ses apprenants.

---

## 1. Choisir un hébergement

⚠️ **Vercel, Netlify, GitHub Pages ne conviennent pas** : ce sont des plateformes
JavaScript/statiques. Il faut du **PHP** et **MySQL**.

| Hébergeur | Prix | PHP + MySQL | Remarque |
|---|---|---|---|
| **Alwaysdata** 🇫🇷 | gratuit (100 Mo) | ✅ | Le plus simple pour un TP : glisser-déposer, PHP 8, MySQL |
| **OVH** | ~3-5 €/mois | ✅ | Site pérenne, nom de domaine |
| **Ionos / PlanetHoster** | ~4-8 €/mois | ✅ | Classique |
| **Railway / Render** | gratuit (limité) | ✅ via Docker | Plus technique |
| **Réseau local de l'école** | gratuit | ✅ | Une salle seulement : `http://192.168.1.x/quiz-arena` |

**Prérequis techniques à vérifier chez l'hébergeur :**

- PHP **8.0 minimum** (8.1+ recommandé)
- Extensions `pdo_mysql`, `mbstring`
- **MySQL 8.0.16+** ou **MariaDB 10.2+** (pour que les contraintes `CHECK` soient appliquées)
- Accès FTP ou SSH pour envoyer les fichiers
- `mod_rewrite` + `AllowOverride All` (pour le `.htaccess`)

---

## 2. Créer la base de données en ligne

1. Dans le panneau de l'hébergeur, crée une base MySQL
   → note : **hôte, port, nom de la base, utilisateur, mot de passe**
2. Ouvre **phpMyAdmin** (fourni par l'hébergeur)
3. Importe **dans cet ordre**, depuis le dossier `sql/` :

```
01_schema_quiz_arena.sql      ← les 6 tables, contraintes et index
02_donnees_quiz_arena.sql     ← 10 catégories, 50 quiz, 500 questions, comptes de démo
```

C'est tout. La table `reponse` et la colonne `role` sont **déjà intégrées** dans le `01`
(les fichiers `04` et `05` ne servent qu'à faire évoluer une base déjà remplie).

> ⚠️ `01_schema_quiz_arena.sql` commence par `DROP TABLE` : **base neuve uniquement**.
> Si tu veux repartir de **tes propres données**, importe seulement le `01`, puis
> ton propre export de données par-dessus.

---

## 3. Envoyer les fichiers

**N'envoie PAS** ces éléments :

```
config/config.php        ← sera recréé sur le serveur
.git/
storage/logs/*.log
```

Envoie tout le reste à la racine du site (`www/`, `public_html/` ou `htdocs/`
selon l'hébergeur).

---

## 4. Créer la configuration de production

Sur le serveur, crée `config/config.php` à partir de `config/config.example.php`
et renseigne **les identifiants du serveur** :

```php
'db' => [
    'host'    => 'mysql.alwaysdata.net',   // fourni par l'hébergeur
    'port'    => 3306,
    'name'    => 'moncompte_quiz',
    'user'    => 'moncompte',
    'pass'    => 'le-mot-de-passe-fourni',
    'charset' => 'utf8mb4',
],
'app' => [
    'debug' => false,   // ⚠️ IMPÉRATIF en production
],
```

### Pourquoi `debug => false` ?

| debug = true (développement) | debug = false (production) |
|---|---|
| Erreurs détaillées à l'écran | Page **500** neutre |
| Chemin des fichiers, requêtes SQL visibles | Détail uniquement dans les journaux |
| Pratique pour corriger | **Indispensable face à un visiteur** |

Une erreur SQL affichée en clair révèle la structure de la base : c'est une
information en or pour un attaquant.

---

## 5. Vérifier après la mise en ligne

Coche chaque point :

- [ ] La page d'accueil s'affiche
- [ ] `/categories` liste les 10 catégories
- [ ] Un quiz se joue de bout en bout (10 questions)
- [ ] `/classement` affiche le podium
- [ ] **`/config/config.php` renvoie une erreur 403** (test de sécurité)
- [ ] HTTPS est actif (cadenas dans le navigateur)
- [ ] Le site s'affiche correctement sur téléphone

### Si `/config/config.php` affiche du code → alerte

Cela signifie que le `.htaccess` n'est pas pris en compte
(`AllowOverride` désactivé chez l'hébergeur).
**Ne laisse pas le site en ligne dans cet état** : demande à l'hébergeur
d'activer `AllowOverride All`, ou déplace `config/` hors du dossier web.

---

## 6. Sécurité : les 5 réglages à ne pas oublier

| # | Réglage | Où |
|---|---|---|
| 1 | `debug => false` | `config/config.php` |
| 2 | **Utilisateur MySQL dédié** (pas `root`) | panneau hébergeur |
| 3 | Droits limités à `SELECT, INSERT, UPDATE, DELETE` | panneau hébergeur |
| 4 | Mot de passe admin changé | `/admin` |
| 5 | Sauvegarde automatique de la base activée | panneau hébergeur |

> 💡 **Jamais `root` en production.** Si la base fuite, tout est perdu ;
> avec un utilisateur limité, l'attaquant ne peut même pas supprimer les tables.

---

## 7. Mettre à jour le site plus tard

### Méthode simple (FTP)
Renvoie uniquement les fichiers modifiés (`src/`, `assets/`).

### Méthode propre (SSH + Git)
```bash
cd ~/www/quiz-arena
git pull
```

---

## 8. Sauvegarde de la base (à faire régulièrement)

```bash
mysqldump -u UTILISATEUR -p NOM_BASE > sauvegarde_$(date +%F).sql
```

Conserve ces fichiers **hors** du dépôt Git (ils contiennent les hashs de mots de passe).

---

## 9. Ce qui n'est pas couvert par cette version

| Point | Statut |
|---|---|
| Réinitialisation de mot de passe **par email** | ❌ Non (pas d'email en base) |
| Gestion des questions via une interface | ❌ Non (import SQL) |
| Modération des pseudos | ⚠️ Partielle (suppression par l'admin) |
| Sauvegardes automatiques | ⚠️ À configurer chez l'hébergeur |

Ces éléments sont des évolutions naturelles (V2) — et de bons sujets à
mentionner en soutenance comme « pistes d'amélioration ».
