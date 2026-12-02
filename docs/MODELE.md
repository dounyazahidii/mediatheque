# Modèle de données

L’application gère un catalogue partagé entre deux médiathèques. Les bibliothécaires suivent les exemplaires, les prêts et les transferts. Les adhérents peuvent réserver une édition et choisir leur site de retrait.

## Entités

| Entité | Rôle | Données principales |
|---|---|---|
| `Site` | Une médiathèque du réseau | Nom, adresse |
| `Oeuvre` | Une création qui peut exister en plusieurs éditions | Titre, type de document (livre, BD ou DVD) |
| `Edition` | Une publication précise d’une œuvre | Œuvre, éditeur, année de publication, ISBN facultatif |
| `Exemplaire` | Une copie physique que l’on peut prêter | Édition, site actuel, code d’inventaire unique, état |
| `Contributeur` | Une personne qui a participé à une publication | Nom affiché |
| `Contribution` | Le rôle d’une personne dans une édition | Contributeur, édition, rôle (auteur, traducteur ou illustrateur) |
| `FormuleAbonnement` | Les conditions de prêt d’un abonnement | Nom, nombre maximal de prêts en cours, durée de prêt en jours |
| `Adherent` | Une personne inscrite au réseau | Nom, e-mail, formule d’abonnement, date de fin d’abonnement |
| `Compte` | L’accès à l’application selon le rôle | E-mail unique, mot de passe haché, rôle, état de validation, fiche d’adhérent pour un compte lecteur |
| `Pret` | L’emprunt d’un exemplaire par un adhérent | Adhérent, exemplaire, dates de prêt, de retour prévu et de retour effectif, statut, pénalité éventuelle |
| `Reservation` | Une demande d’emprunt placée dans une file d’attente | Adhérent, édition, site de retrait, date de demande, statut, exemplaire attribué et date limite de retrait si disponibles |
| `Transfert` | Le déplacement d’un exemplaire entre deux sites | Exemplaire, site de départ, site d’arrivée, dates de départ et d’arrivée, statut |

## Diagramme

```mermaid
erDiagram
    OEUVRE ||--o{ EDITION : "a pour éditions"
    EDITION ||--o{ EXEMPLAIRE : "existe en"
    SITE ||--o{ EXEMPLAIRE : "gère"
    EDITION ||--o{ CONTRIBUTION : "inclut"
    CONTRIBUTEUR ||--o{ CONTRIBUTION : "assure"
    FORMULE_ABONNEMENT ||--o{ ADHERENT : "s’applique à"
    ADHERENT |o--o| COMPTE : "est associé à"
    ADHERENT ||--o{ PRET : "effectue"
    EXEMPLAIRE ||--o{ PRET : "fait l’objet de"
    ADHERENT ||--o{ RESERVATION : "dépose"
    EDITION ||--o{ RESERVATION : "fait l’objet de"
    SITE ||--o{ RESERVATION : "sert de lieu de retrait"
    EXEMPLAIRE |o--o{ RESERVATION : "est attribué à"
    EXEMPLAIRE ||--o{ TRANSFERT : "fait l’objet de"
    SITE ||--o{ TRANSFERT : "est le site de départ"
    SITE ||--o{ TRANSFERT : "est le site d’arrivée"
```

## Choix de conception

- Une œuvre peut avoir plusieurs éditions. Chaque édition peut avoir plusieurs exemplaires. Par exemple, une même édition du *Petit Prince* peut avoir deux copies physiques, une dans chaque médiathèque.
- Un prêt porte sur un exemplaire précis. Un exemplaire peut figurer dans plusieurs prêts au fil du temps, avec un seul prêt en cours à la fois. La formule de l’adhérent fixe le nombre maximal de prêts simultanés et la date de retour prévue.
- Une réservation porte sur une édition. Au retour d’un exemplaire disponible, la demande en attente la plus ancienne est servie en premier. Si le site de retrait est différent, l’exemplaire peut être transféré. Le délai de retrait de 48 heures commence lorsqu’il est disponible au site choisi.
- Une prolongation est possible si aucune réservation n’attend cette édition. Un retour tardif peut entraîner une pénalité. L’état de l’exemplaire permet de signaler une copie abîmée ou perdue.
- Un transfert garde la trace des deux sites. L’exemplaire est indisponible pendant le trajet et son site actuel est mis à jour à la réception.
- Les prêts et les réservations gardent leur historique. Les montants sont enregistrés en centimes de MAD. L’import peut créer une édition dont l’éditeur, l’année ou la couverture restent à compléter.
