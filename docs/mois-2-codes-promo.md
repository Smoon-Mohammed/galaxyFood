# Mois 2 : frais de livraison et codes promo

| Règle | Où elle est codée | Test |
|---|---|---|
| R13 : livraison à 2,99 € par commande | `OrderAmounts::calculate` | `testTheDeliveryFeeIsAddedToEveryOrder` |
| R14a : un code retire un montant fixe en euros | `Promotion` | `testAPromotionAlwaysRemovesSomething` |
| R14b : la réduction porte sur les plats, jamais sur la livraison | `Promotion::discountOn`, `OrderAmounts` | `testThePromoCodeReducesTheDishesButNotTheDelivery` |
| R14c : au pire, les plats sont gratuits | `Promotion::discountOn` | `testAtWorstTheDishesAreFreeAndTheDeliveryIsStillPaid` |
| R14d : un seul code par commande | `Cart::applyPromoCode` | `testANewPromoCodeReplacesThePreviousOne` |
| R8 précisée : minimum sur les plats, avant la réduction, sans la livraison | `Order::place` | `testTheMinimumIsCheckedBeforeTheDiscount`, `testTheDeliveryFeeDoesNotCountTowardsTheMinimum` |

## Choix

- **« Total » n'existe plus.** Une commande a un montant des plats, une réduction, des frais de livraison et un montant payé. Le restaurant ne voit que le montant des plats : la réduction est payée par FoodGalaxy.
- **Un code ne sert qu'une fois par client.** C'est notre hypothèse de l'atelier 2 (3.6), pas une règle officielle : « son code PIZZA5 ne fonctionne plus » (mois 6) laisse penser qu'il est consommé. **À confirmer avec le marketing.** Une contrainte en base l'impose aussi si deux commandes partent en même temps.
- **`Promotion` et `PromoCodeUse` sont deux agrégats.** Rien n'oblige à les garder cohérents ensemble, et `PromoCodeUse` cite le client et la commande par leur identifiant.
- **Les commandes du mois 1 gardent leur montant** : 0 € de livraison et pas de réduction.

## Lancer un code

Le marketing n'a pas encore d'écran :

```bash
php bin/console app:promotion:lancer PIZZA5 5
```
