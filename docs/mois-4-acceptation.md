# Mois 4 : le restaurant doit accepter

| Règle | Où elle est codée | Test |
|---|---|---|
| R16a : le restaurant accepte chaque commande | `Order::accept` | `testTheRestaurantCanAcceptInTime` |
| R16b : sans réponse en 3 minutes, commande annulée et client remboursé | `Order::expire`, `ExpireUnansweredOrders` | `testWithoutAnswerTheOrderIsCancelledAndTheCustomerFullyRefunded`, `testTheRestaurantCannotAcceptAfterThreeMinutes` |
| R16c : le restaurant ne peut pas refuser | aucune action « refuser » n'existe | — |
| E7 : le code promo est rendu si la commande est annulée | `OrderCancelled` → `GivePromoCodeBack` | vérifié sur le site |

## La vie d'une commande

```mermaid
stateDiagram-v2
  [*] --> Passée : le client passe commande
  Passée --> Acceptée : le restaurant accepte à temps
  Passée --> Annulée : 3 minutes sans réponse (expirée)
```

## Choix

- **Une seule autorité.** Seule la commande change son statut (atelier 2, 3.5). Le contrôleur, la tâche automatique et le restaurant lui demandent ; elle accepte ou refuse.
- **Le délai est vérifié par la commande elle-même.** Même si la tâche automatique a du retard, une commande de 3 minutes ne peut plus être acceptée.
- **Premier événement du domaine.** La commande annonce `OrderCancelled`. Le contexte Promotion réagit et rend le code, sans que la commande connaisse cette règle. Tout est enregistré dans la même transaction.
- **Deux actions au même instant.** La commande est réservée en base pendant le changement (`OrderRepository::lock`) : la première gagne, la seconde est refusée avec un message.
- **Commandes d'avant le mois 4** : considérées comme acceptées, sinon elles auraient toutes été annulées.

## Qui surveille l'heure ?

- Avant d'afficher des commandes, le site annule celles qui ont dépassé le délai. Cela suffit pour que personne ne voie un statut faux.
- Pour rembourser même si personne n'ouvre le site, lancer chaque minute :

```bash
* * * * * php /chemin/food-galaxy/bin/console app:commandes:expirer
```
