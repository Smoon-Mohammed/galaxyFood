# API FoodGalaxy pour l'application mobile

Pour l'équipe qui développe l'application mobile. Version 1.

**Adresse de base :** `https://<serveur>/api/v1`. Si le serveur ne réécrit pas les adresses : `https://<serveur>/<dossier>/public/index.php/api/v1`.

## L'essentiel

- Tout est en JSON. Envoyez `Content-Type: application/json`.
- **Les montants sont en centimes** : `2099` veut dire 20,99 €.
- Les dates sont au format ISO 8601, avec leur fuseau.
- Le panier reste sur le téléphone. Vous l'envoyez en entier pour calculer le prix, puis pour commander.
- Ne calculez pas les prix et ne recopiez pas les règles : demandez-les à l'API. Elle applique celles du site.
- Le paiement est simulé : une commande créée est considérée comme payée.

## Adresses

| Méthode | Adresse | Jeton | Rôle |
|---|---|---|---|
| POST | `/inscription` | non | Créer un compte client. Renvoie un jeton. |
| POST | `/connexion` | non | Se connecter. Renvoie un jeton. |
| POST | `/deconnexion` | oui | Rendre le jeton inutilisable. Réponse vide (204). |
| GET | `/restaurants` | non | Les restaurants ouverts. |
| GET | `/restaurants/{id}` | non | La carte : seulement les plats disponibles. 404 si le restaurant est fermé. |
| POST | `/panier/calculer` | facultatif | Le prix d'un panier, code promo compris, sans commander. |
| POST | `/commandes` | oui | Passer commande (201). |
| GET | `/commandes` | oui | Les commandes du client, la plus récente d'abord. |
| GET | `/commandes/{id}` | oui | Suivre une commande. |
| POST | `/commandes/{id}/annuler` | oui | Annuler une commande. |

## Se connecter

`/inscription` attend `lastName`, `firstName`, `email` et `password` (8 caractères au moins). `/connexion` attend `email` et `password` :

```json
{ "email": "lea@foodgalaxy.test", "password": "foodgalaxy" }
```

Les deux répondent `{ "token": "…" }`. Envoyez ensuite ce jeton dans chaque requête :

```
Authorization: Bearer <jeton>
```

Il est valable 30 jours. Gardez-le dans le stockage sécurisé du téléphone.

## Calculer et commander

Les deux adresses attendent le même contenu :

```json
{
  "items": [ { "dishId": 1330, "quantity": 2 } ],
  "promoCode": "PIZZA5"
}
```

- Un panier ne contient que les plats d'un seul restaurant.
- `quantity` va de 1 à 50, et chaque plat n'apparaît qu'une fois.
- `promoCode` est facultatif. Un seul code par commande. Avec un jeton, `/panier/calculer` vérifie aussi que le client ne l'a pas déjà utilisé.

Réponse de `/panier/calculer` :

```json
{
  "restaurantId": 248,
  "promoCode": "PIZZA5",
  "amounts": { "dishesAmount": 2300, "discount": 500, "deliveryFee": 299, "amountPaid": 2099 },
  "missingToReachMinimum": 0
}
```

`missingToReachMinimum` est ce qui manque pour atteindre le minimum du restaurant. Au-dessus de 0, la commande sera refusée.

`POST /commandes` répond avec la commande créée, la même que `GET /commandes/{id}`.

**Si le réseau coupe pendant `POST /commandes`**, ne renvoyez pas la commande tout de suite : elle a peut-être été créée. Regardez d'abord `GET /commandes`.

## Suivre une commande

| `status` | `statusLabel` | À montrer au client |
|---|---|---|
| `passee` | en attente du restaurant | Le restaurant a jusqu'à `acceptanceDeadline` pour accepter. Aucun message de livraison. |
| `acceptee` | acceptée | Le repas se prépare. `courierFirstName` est vide tant qu'aucun livreur n'est trouvé. |
| `recuperee` | repas récupéré | Le livreur arrive. |
| `livree` | livrée | Terminé. |
| `annulee` | annulée | `cancellationCause` dit pourquoi, `refundedAmount` combien est remboursé. |

Interrogez `GET /commandes/{id}` toutes les 10 à 15 secondes tant que la commande est en cours.

## Annuler une commande

`refundIfCancelled`, dans la commande, est ce que le client récupère s'il annule maintenant, en centimes. Il vaut `null` si l'annulation n'est plus possible. Montrez ce montant au client avant qu'il confirme, puis renvoyez-le :

```json
{ "reason": "attente_trop_longue", "expectedRefund": 2099 }
```

| `reason` | Texte à montrer |
|---|---|
| `attente_trop_longue` | Attente trop longue |
| `erreur_commande` | Erreur dans ma commande |
| `autre_raison` | Autre raison |

La réponse est la commande annulée. Si le restaurant a accepté entre-temps, le remboursement a changé : l'API refuse (`order_action_refused`). Relisez la commande et montrez le nouveau montant.

## Erreurs

```json
{ "error": { "code": "order_refused", "message": "Le minimum de commande de ce restaurant est de 12,00 € (votre panier : 3,90 €)." } }
```

`message` est en français et peut être montré au client. Utilisez `code` dans votre programme.

| Réponse | `code` | Sens |
|---|---|---|
| 400 | `bad_request` | JSON invalide, ou champ du mauvais type |
| 401 | `login_required` | Il manque le jeton |
| 401 | `invalid_token` | Jeton expiré ou inconnu : reconnectez le client |
| 401 | `invalid_credentials` | Email ou mot de passe incorrect |
| 403 | `customers_only` | Ce compte n'est pas un compte client |
| 404 | `not_found` | Adresse, restaurant ou commande introuvable |
| 405 | `method_not_allowed` | Mauvaise méthode pour cette adresse |
| 415 | `json_expected` | Il manque `Content-Type: application/json` |
| 422 | `invalid_fields` | Inscription : `fields` donne un message par champ |
| 422 | `email_already_used` | Un compte existe déjà avec cet email |
| 422 | `invalid_item`, `duplicate_dish`, `unknown_dish` | Un plat du panier est mal envoyé |
| 422 | `cart_belongs_to_another_restaurant` | Plats de deux restaurants différents |
| 422 | `dish_cannot_be_ordered` | Plat masqué ou restaurant fermé |
| 422 | `promo_code_refused` | Code inconnu ou déjà utilisé |
| 422 | `order_refused` | Commande refusée, par exemple sous le minimum |
| 422 | `reason_required` | Annulation : motif absent ou inconnu |
| 422 | `order_action_refused` | Annulation refusée : trop tard, déjà annulée, ou remboursement changé |
| 422 | `refused` | Autre refus, par exemple un code promo mal écrit |
| 500 | `error` | Erreur de notre côté |
