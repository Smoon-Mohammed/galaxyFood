# Mois 7 : le client annule sa commande

| Règle | Où elle est codée | Test |
|---|---|---|
| 1. Le client peut annuler tant que le livreur n'a pas récupéré le repas | `Order::cancelByCustomer`, `Order::getRefundIfCancelled` | `testAnOrderCannotBeCancelledOnceItsMealIsPickedUp` |
| 2. Avant l'acceptation : tout est remboursé et le code promo est réutilisable | `Order::getRefundIfCancelled`, `Promotion\…\WhenOrderCancelled` | `testBeforeAcceptanceTheCustomerIsFullyRefunded`, `testThePromoCodeIsOnlyGivenBackBeforeAcceptance` |
| 3. Après l'acceptation : seuls les frais de livraison sont remboursés, le restaurant est payé, le code n'est pas rendu | `Order::getRefundIfCancelled`, `Order::isDueToRestaurant`, `Promotion\…\WhenOrderCancelled` | `testAfterAcceptanceOnlyTheDeliveryFeeIsRefundedAndTheRestaurantIsPaid`, `testThePromoCodeIsOnlyGivenBackBeforeAcceptance` |
| 4. Un motif est obligatoire, parmi trois | `CancellationReason` | `testThereAreExactlyThreeReasons` |
| 5. Le restaurant est prévenu ; le livreur attribué aussi, et il reçoit 2 € | espaces restaurant et livreur, `Delivery::stop` | `testTheAssignedCourierReceivesTwoEuros` |

## Ce qui se passe quand le client annule

```mermaid
flowchart LR
  C[Client : Annuler ma commande] --> O{La commande décide}
  O -- repas déjà récupéré --> R[Refusé]
  O -- annulée --> E[Événement : OrderCancelled]
  E --> P[Promotion : rend le code si le restaurant n'avait pas accepté]
  E --> L[Livraison : arrête la course, dédommage le livreur de 2 €]
```

La commande ne connaît ni les codes promo ni les livreurs. Elle annonce un fait (« annulée, après ou avant l'acceptation ») et chaque contexte applique sa propre règle. Tout est enregistré ensemble, ou rien ne l'est.

## Choix

- **Le client confirme un montant précis.** Si le restaurant accepte pendant que le client hésite, le remboursement passe de tout à 2,99 €. L'annulation est alors refusée, et le client voit le nouveau montant avant de confirmer à nouveau.
- **Restaurant et livreur sont prévenus dans leur espace pendant 30 minutes.** La page se recharge seule toutes les 15 secondes. La durée de 30 minutes est notre choix.
- **Pas de livreur attribué, pas de dédommagement.**
- **Cause et motif sont deux notions.** La cause dit ce qui a annulé la commande (délai dépassé, ou client) ; le motif dit pourquoi le client l'a fait.
- **L'application mobile a la même annulation** (`POST /commandes/{id}/annuler`), par le même cas d'usage : c'est R15.
- **La règle E7 est précisée.** « Commande annulée, code rendu » n'est plus vrai si le restaurant avait accepté. E12 aussi : une commande annulée après l'acceptation est due au restaurant.

## Vocabulaire ajouté

| Terme | Sens | À ne pas confondre avec |
|---|---|---|
| Motif d'annulation (`CancellationReason`) | Pourquoi le client annule | Cause d'annulation (`CancellationCause`) |
| Dédommagement du livreur (`courierCompensation`) | 2 € pour une course arrêtée | Rémunération de course (`CourierEarning`), pour une course livrée |
| Réclamation (`Complaint`, pas codé) | Le client se plaint **après** la livraison | Annulation, qui n'existe qu'**avant** la récupération du repas |

## Points ouverts

| Question | Pourquoi on ne décide pas | À qui la poser |
|---|---|---|
| Un client veut « annuler » après la livraison parce que c'était froid. Que fait-on ? | Le repas est livré : ce n'est plus une annulation mais une réclamation. Qui rembourse, le restaurant ou FoodGalaxy ? Aucune règle ne le dit. | Le fondateur, avec le support |
| Qui paie les 2 € et les plats non livrés quand le client annule après l'acceptation ? Le client a payé les plats, mais la réduction d'un code promo reste à la charge de FoodGalaxy. | C'est une règle de comptabilité. | Comptable |
| La commission de 15 % s'applique-t-elle à une commande annulée mais payée au restaurant ? | « Payé normalement » peut vouloir dire avec ou sans commission. | Comptable |
