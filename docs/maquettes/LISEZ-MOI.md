# Maquettes — Quiz Arena

Ces images sont les **exports de référence** du fichier Figma.
Elles servent au README et à la soutenance (pas au fonctionnement de l'app).

| Fichier | Contenu |
|---|---|
| `planche-hifi.png` | 6 écrans desktop + 6 mobiles, version finale |
| `planche-lofi.png` | les mêmes en wireframe (structure seule) |
| `schema-bdd.png` | schéma relationnel (6 tables, 7 clés étrangères) |

## Le fichier Figma

- 3 pages : **LoFi / Wireframe**, **HiFi / Maquette**, **Composants**
- 24 frames : 6 écrans × (desktop 1440 × 1024 + mobile 390 × 844)
- 25 styles de couleur, 8 styles de texte, 11 composants avec variantes
- Tous les frames sont en **auto-layout** (pas des rectangles posés à la main)

## Le schéma de base

`sql/06_schema_drawsql.sql` est la version nettoyée du schéma, importable
dans drawSQL (Import → SQL). Il contient les 6 tables et les 7 clés
étrangères, sans le bruit d'un export phpMyAdmin.
