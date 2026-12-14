# Dossier sql/

## `03_requetes_quiz_arena.sql`
Bibliothèque des requêtes de l'application (lecture, classement, contrôles
qualité). Fichier **de référence** : on y copie les requêtes dans les modèles
PHP. Il contient des `INSERT`/`UPDATE` d'exemple, ne pas l'exécuter en entier.

## Scripts du modèle v2 (non inclus ici)
`01_schema_quiz_arena.sql` et `02_donnees_quiz_arena.sql` ont été livrés
séparément. Ils créent le modèle cible (8 tables : categorie, difficulte,
utilisateur, quiz, question, proposition, partie, reponse).

> ⚠️ **NE PAS LES EXÉCUTER sur la base actuelle** : `01_schema` commence par
> `DROP TABLE` et effacerait les 500 questions déjà saisies.
> La migration vers ce modèle se fera par un script dédié, sans perte de données.
