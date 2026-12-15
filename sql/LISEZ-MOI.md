# Dossier sql/

Ordre d'import à respecter.

## 🆕 Installation sur une base VIDE

```
1. 01_schema_quiz_arena.sql   → les 6 tables, contraintes et index
2. 02_donnees_quiz_arena.sql  → 10 catégories, 50 quiz, 500 questions,
                                 2000 propositions, 4 comptes de démo
```

C'est tout. Les fichiers `04` et `05` sont **déjà intégrés** dans le `01`.

## 🔄 Migration d'une base EXISTANTE (déjà remplie)

À n'exécuter que si tu as déjà des données et que tu ne veux pas les perdre :

```
1. 04_table_reponse.sql   → ajoute la table `reponse`
2. 05_role_admin.sql      → ajoute la colonne `role` et promeut un admin
```

> ⚠️ `01_schema_quiz_arena.sql` commence par `DROP TABLE` : **ne l'exécute
> jamais** sur une base contenant de vraies données.

## 📖 03_requetes_quiz_arena.sql

Bibliothèque de requêtes commentées (lecture, classement, contrôles qualité).
Fichier **de référence** : on y copie les requêtes dans les modèles PHP.
Il contient des `INSERT`/`UPDATE` d'exemple, ne pas l'exécuter en entier.

## 👤 Comptes de démonstration

| Pseudo | Rôle | Mot de passe |
|---|---|---|
| alex | admin | `demo1234` |
| samia | joueur | `demo1234` |
| noah | joueur | `demo1234` |
| lina | joueur | `demo1234` |

**À changer avant toute mise en ligne.**
