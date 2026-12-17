# Mois 3 : l'application mobile

| Règle | Où elle est codée | Test |
|---|---|---|
| R15 : l'application mobile passe commande, codes promo compris, exactement comme le site | `ApiOrderController` appelle `AddToCart`, `ApplyPromoCode`, `ViewCart` et `PlaceOrder` | `testACartHoldsOneRestaurantOnEveryChannel`, et le même panier comparé sur les deux canaux |

La documentation pour l'entreprise qui développe l'application : [api-mobile.md](api-mobile.md).

## Choix

- **Aucune règle dans l'API.** Elle appelle les cas d'usage du site. Une règle changée pour le site change aussi pour le mobile.
- **Une seule différence : où vit le panier.** Le port `CartRepository` a deux adaptateurs : la session pour le site, la requête pour le mobile. `CartRepositoryByChannel` choisit. Le domaine n'a pas changé.
- **Un jeton au lieu d'une session.** Il dure 30 jours et seule son empreinte est en base. L'application mobile est réservée aux clients.
- **Les refus du métier ont une seule traduction.** `ApiErrorListener` transforme toute `DomainException` en réponse 422, avec le message du site.
- **L'adresse contient la version (`/v1`)**, car on ne contrôle pas quand les clients mettent à jour leur application.

## Points ouverts

| Question | À qui la poser |
|---|---|
| Combien de temps un client reste-t-il connecté ? 30 jours aujourd'hui. | Responsable produit |
| Si le réseau coupe, l'application peut envoyer deux fois la même commande. Faut-il un numéro de demande unique pour l'empêcher ? | Responsable produit, avec l'entreprise mobile |
| Combien d'essais de mot de passe autoriser ? Aucune limite aujourd'hui, ni sur le site ni sur le mobile. | Responsable technique |
