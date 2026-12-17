# Mois 5 et 6 : les livreurs, et le samedi soir

Les règles R20 à R24 (corrigé de l'atelier 2) n'ont pas été recopiées dans le projet. Le code suit donc nos règles E1 à E10. **À rapprocher des règles officielles dès qu'on les a.**

| Règle | Où elle est codée | Test |
|---|---|---|
| R17 : un livreur disponible est attribué | `AssignCourier`, `Delivery::assignTo` | `testACourierDoesOneDeliveryAtATime` |
| R18 : le livreur indique quand il a livré | `CompleteDelivery` | `testAnOrderIsDeliveredAfterItsMealIsPickedUp` |
| E1 : pas de livreur si la commande n'est pas acceptée | `OrderAccepted` → `WhenOrderAccepted` | `testACourierIsOnlyRequestedOnceTheOrderIsAccepted` |
| E2 : pas de message de livraison au client avant l'acceptation | `templates/order/show.html.twig` | vérifié sur le site |
| E3 : une commande annulée n'est jamais livrée | `Order::pickUp`, `Order::deliver` | `testACancelledOrderCannotBePickedUp`, `testACancelledOrderCannotBeDelivered` |
| E4 : commande annulée, course arrêtée et livreur prévenu | `OrderCancelled` → `StopDelivery` | `testACancelledOrderStopsTheDeliveryAndFreesTheCourier` |
| E9 : repas récupéré, la commande n'expire plus | `Order::isExpired` | `testAPickedUpOrderNeverExpires` |
| E10 : livraison enregistrée seulement si le repas a été récupéré | `Order::deliver` | `testAnOrderCannotBeDeliveredBeforeItsMealIsPickedUp` |

E5 à E8 (restaurant, client, code promo, alerte) datent du mois 4 : voir [mois-4-acceptation.md](mois-4-acceptation.md).

## Une contradiction tranchée

R17 dit « dès qu'une commande est **passée** ». Le samedi soir, des livreurs sont partis pour des commandes jamais acceptées. On attribue donc le livreur dès que la commande est **acceptée**. À faire confirmer par le responsable des opérations.

## La vie d'une commande

```mermaid
stateDiagram-v2
  [*] --> Passée : le client passe commande
  Passée --> Acceptée : le restaurant accepte à temps
  Passée --> Annulée : 3 minutes sans réponse
  Acceptée --> Récupérée : le livreur prend le repas
  Récupérée --> Livrée : le livreur déclare la livraison
```

## Choix

- **Un nouveau contexte, `Delivery`.** La course (`Delivery`) et la commande (`Order`) ont chacune leur statut. La course ne connaît de la commande que son numéro.
- **Le livreur propose, la commande décide.** `PickUpMeal` et `CompleteDelivery` demandent d'abord à la commande. Si elle refuse, rien n'est enregistré, ni d'un côté ni de l'autre : l'application du livreur et FoodGalaxy ne peuvent plus se contredire.
- **Disponible** = en service et sans course en cours. Le livreur qui attend depuis le plus longtemps passe en premier.
- **Pas de livreur disponible :** la course attend. Elle est attribuée dès qu'un livreur ouvre ou recharge son espace, ce que la page fait seule toutes les 15 secondes.
- **Deux commandes au même instant, un seul livreur :** le livreur est réservé en base pendant l'attribution, la seconde commande attend. Vérifié avec deux processus simultanés.
- **Commandes acceptées avant le mois 5 :** considérées comme livrées, sans heure de livraison.

## Points ouverts

| Question | À qui la poser |
|---|---|
| Aucune adresse de livraison n'est demandée au client : où va le livreur ? | Responsable produit |
| Que faire si aucun livreur n'est disponible pendant longtemps ? Aujourd'hui, la commande attend. | Responsable des opérations |
| Un livreur peut-il rendre une course (panne, accident) ? Aujourd'hui, non. | Responsable des opérations |
| Le restaurant doit-il signaler que le repas est prêt ? C'est sur notre frise, mais aucune règle ne le demande. | Responsable des partenariats |
