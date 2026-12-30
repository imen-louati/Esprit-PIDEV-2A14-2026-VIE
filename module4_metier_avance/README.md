# Module 4 — Événements, sponsors, dons et paiements

Ce dossier contient les fichiers du module 4, rangés selon l'arborescence du projet VIE.

## Contenu

- `app/Controllers/` : contrôleurs des événements, sponsors, dons, communauté et paiements.
- `app/Models/` : modèles de financement et statistiques des dons.
- `app/Core/` : validation, génération de reçus PDF, graphiques et passerelles de paiement.
- `app/Views/pages/` : pages du module.
- `database/` : scripts SQL du module.
- `INTEGRATION.md` : étapes et extraits à appliquer dans les fichiers partagés du projet.

## Avant le push

**Important :** ce ZIP contient le module, pas une copie complète de l'application VIE.  
Le module n'est pas autonome tant que les intégrations indiquées dans `INTEGRATION.md` ne sont pas appliquées au projet principal (routes, menu latéral, helpers et CSS).

1. Décompresser ce dossier à la racine du dépôt VIE.
2. Copier/fusionner `app/` et `database/` avec les dossiers existants, sans écraser les fichiers partagés.
3. Suivre `INTEGRATION.md` et intégrer manuellement les ajouts indiqués.
4. Vérifier la configuration de la base `BaseDeVie` et des fournisseurs de paiement.
5. Exécuter les tests du projet, puis vérifier `git status` et les changements avant le commit.

## Vérification effectuée

Les fichiers PHP présents dans ce paquet ont passé le contrôle de syntaxe `php -l`.
Cela ne remplace pas un test fonctionnel avec la base de données et le projet principal.
