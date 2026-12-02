# Journal des décisions

## 1er décembre 2026 · Catalogue et exemplaires

- **Œuvre, édition et exemplaire.** Deux éditions d’un même roman appartiennent à une œuvre. Elles restent distinctes pour l’ISBN, l’éditeur, la date et les contributeurs. Le code d’inventaire identifie la copie physique. Un DVD ou une notice incomplète peut être enregistré sans ISBN.
- **Auteurs, traducteurs et illustrateurs.** Une contribution relie une personne et une édition avec un rôle. Elle permet plusieurs personnes pour un rôle et plusieurs rôles pour une personne.
- **Réservations intersites.** Un adhérent peut choisir l’autre site. Sa demande rejoint la file de l’édition. La copie est choisie en priorité sur le site de retrait. En l’absence de copie locale disponible, un transfert est créé.
- **Délai de retrait.** La copie est réservée 48 heures à partir de sa mise à disposition. Une expiration permet de servir la demande suivante. Deux demandes enregistrées à la même seconde sont départagées par leur identifiant.
- **Open Library.** Un ISBN existant conserve sa fiche locale. Les champs facultatifs d’une notice incomplète restent vides et peuvent être complétés en administration. Une notice sans titre reste à traiter. L’import rattache la nouvelle édition à une seule œuvre correspondante lorsque le titre et le premier auteur permettent de l’identifier. Les résultats ambigus créent une fiche distincte à vérifier.

## 1er décembre 2026 · Circulation et accès

- Le verrou MySQL sur l’édition ordonne les opérations concurrentes sur ses copies et sa file. L’emprunt verrouille aussi l’adhérent avant de vérifier sa limite. Une copie en transfert est indisponible et son site est mis à jour à la réception.
- L’échéance découle de la durée de la formule au moment du prêt. Un prêt en retard ou une édition encore attendue empêche une prolongation. Les pénalités sont conservées en centimes de MAD avec le tarif en vigueur à l’ouverture du prêt. Une copie perdue ou abîmée devient indisponible.
- L’espace adhérent est limité à sa fiche et à ses opérations. Le bibliothécaire travaille sur le catalogue et la circulation. L’administrateur gère aussi les comptes et les formules.

## 1er décembre 2026 · Vérification et recours à l’IA

- La préparation Windows, le dépôt et les premières entités ont été réalisés avec un accompagnement pas à pas. L’agent a ensuite pris en charge le reste de l’implémentation et les vérifications à la demande de la candidate.
- Les tests de circulation utilisent une base MySQL de test. Les tests Open Library simulent les réponses du fournisseur pour couvrir le lot, l’ISBN invalide et l’indisponibilité du service.

## 2 décembre 2026 · Inscription et recherche

- Le formulaire public propose les rôles adhérent et bibliothécaire. Le compte adhérent est ouvert immédiatement. Un administrateur en place vérifie les demandes de bibliothécaire avant de leur attribuer leurs droits. Les comptes administrateurs se créent dans l’administration.
- Le catalogue peut être filtré par site et par disponibilité immédiate. Une même règle de disponibilité alimente la recherche et la fiche du document.
