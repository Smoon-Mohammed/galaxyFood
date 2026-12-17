# FoodGalaxy v1 (mois 1) : ce qui est construit et pourquoi

Périmètre : les annexes A à F du mois 1. Rien des mois 2 à 6 (« Ne cherchez pas à anticiper la suite »).

## Acteurs et écrans

| Acteur | Où | Ce qu'il peut faire |
|---|---|---|
| Client (utilisateur, pour la compta) | `/`, `/restaurants/{id}`, `/panier`, `/mes-commandes` | S'inscrire (nom, prénom, email, mot de passe), voir les restaurants ouverts et leur minimum, remplir un panier d'un seul restaurant, commander, revoir ses commandes |
| Restaurateur | `/espace-restaurant` | Ouvrir / fermer, gérer sa carte (4 rubriques), masquer un plat en rupture, voir les commandes de son restaurant |
| Responsable des opérations | `/admin` | Créer un restaurant puis le compte du restaurateur, voir toutes les commandes et les cartes, en lecture seule |

## Règles et où elles sont codées

| Règle | Source | Code | Test |
|---|---|---|---|
| Il faut un compte pour commander | A | `security.yaml` (`/panier/commander`), `Order::place` | `testOnlyACustomerAccountCanOrder` |
| On ne montre que les restaurants ouverts | A, F P3 | `RestaurantRepository::open`, `RestaurantController` | — |
| Un panier = un seul restaurant | A, C 4.1 | `Cart::add`, `Order::place` | `testACartOnlyHoldsOneRestaurant`, `testAnOrderOnlyContainsDishesOfItsRestaurant` |
| Minimum propre à chaque restaurant, sur le prix des plats | B, C 4.3 | `Restaurant::minimumOrderAmount`, `Order::place` | `testEachRestaurantHasItsOwnMinimum`, `testAnOrderBelowTheRestaurantMinimumIsRefused` |
| Le minimum se voit avant de remplir le panier | F P15 | liste et page restaurant | — |
| Prix TTC > 0 | C 3.1 | `Dish::changePrice`, `Assert\Positive` | `testAPriceMustBeGreaterThanZero` |
| Le prix est figé à la commande | C 3.2, D | `OrderLine::unitPrice` | `testThePriceIsFrozenAtTheOrderDate` |
| Pas de commande si le restaurant est fermé | C 4.2 | `Order::place` | `testAClosedRestaurantCannotReceiveAnOrder` |
| Pas de plat masqué dans une commande | B, C 4.2 | `Order::place`, `Restaurant::getAvailableMenu` | `testAHiddenDishCannotBeOrdered` |
| 4 rubriques exactement | B | `MenuSection` | `testThereAreExactlyFourSections` |
| Montant des plats = somme quantité × prix unitaire, au centime | D | montants en centimes (entiers), `Order::place` | `testTheDishesAmountIsTheSumOfQuantityTimesUnitPriceToTheCent` |
| Une ligne à 0 n'existe pas, mettre 0 retire du panier | D, F P18 | `OrderLine`, `Cart::changeQuantity` | `testALineWithZeroQuantityDoesNotExist`, `testSettingTheQuantityToZeroRemovesTheDish` |
| Un restaurateur = un restaurant, il ne voit que le sien | B, C 5.2 | `Restaurant::assignOwner`, `CurrentRestaurant::denyUnlessMine` | `testOneRestaurateurManagesOneRestaurant` |
| Le client ne voit que ses commandes | F P9 | `CustomerOrderController` | `testACustomerOnlyOwnsTheirOrders` |
| FoodGalaxy crée le restaurant puis le compte | C 5.1, E | `CreateRestaurant`, `CreateRestaurateurAccount` | — |
| Les opérations voient tout, ne modifient rien | E | `AdminRestaurantController`, `AdminOrderController` (aucune route d'écriture sur commandes / cartes) | — |
| Au plus 50 exemplaires d'un même plat par panier (garde-fou technique, à confirmer avec le métier) | — | `Cart::MAX_QUANTITY` | `testTheQuantityOfADishIsCapped` |
| Prix et minimum de commande plafonnés à 1 000 € à la saisie (garde-fou technique, à confirmer) | — | `DishData`, `RestaurantData` | — |
| Paiement simulé : la commande est payée | A | `PlaceOrder` | — |

## Contradictions tranchées

| Contradiction | Choix | Pourquoi |
|---|---|---|
| A dit 15 € de minimum ; B et C 4.3 disent un minimum par restaurant (10 à 20 €) | Minimum par restaurant | Le contrat signé fait foi. La fourchette 10–20 € est un usage, pas un blocage dans l'outil |
| F P7 veut commander sans compte ; A l'interdit | Compte obligatoire | Décision du fondateur en réunion |
| F P12 veut sushi + pizza ; A et C 4.1 l'interdisent | Un seul restaurant | Décision du fondateur et contrat |
| Le fondateur : les opérations peuvent modifier une carte « si le resto le demande » ; les opérations préfèrent ne pas | Pas de modification | C 5.2 et annexe E. À reconfirmer avec le fondateur |
| La compta dit « clients » pour les restaurants | Dans le code : `Customer` = la personne qui commande, `Restaurant` = le partenaire | Glossaire de l'atelier 2 |

## Points restés ouverts

- « Savoir qui a modifié quoi » (annexe E) : pas d'historique des modifications de carte en v1. Seul le restaurateur peut modifier sa carte, donc l'auteur est connu.
- Les formules (entrée + plat à 12 €) sont pour plus tard (A).

## Installation sur le serveur pédagogique

- Base : `dblogin5873` (MariaDB). `php bin/console doctrine:migrations:migrate` puis `php bin/console doctrine:fixtures:load` pour la démo.
- Données de démo : 15 restaurants fictifs, dont 13 ouverts, un fermé (Crêperie Saint-Jean) et un juste signé, sans compte ni carte (Green Croix-Rousse). **`fixtures:load` efface toute la base avant de la remplir.**
- Comptes de démo (mot de passe `foodgalaxy`) : `lea@foodgalaxy.test` (cliente), `marco@` / `yuki@` / `paul@foodgalaxy.test` et un par nouveau restaurant, par exemple `sofia@` ou `erwan@foodgalaxy.test` (restaurateurs), `samir@` / `ines@foodgalaxy.test` (livreurs), `operations@foodgalaxy.test` (opérations).
- Apache sert tout `/var/www/html` et ignore les `.htaccess` (`AllowOverride None`) :
  - les pages s'ouvrent par `…/food-galaxy/public/index.php/…`. Ailleurs (serveur de développement PHP, ou Apache qui lit le `.htaccess`), les adresses sont propres, sans `index.php`. `public/index.php` choisit tout seul : le `.htaccess` définit `FOODGALAXY_CLEAN_URLS` quand il est lu ;
  - le mot de passe MySQL est dans `.env.local.php` (ignoré par git). Apache l'exécute au lieu de l'afficher, il ne fuit donc pas. Un `.env.local` en texte serait téléchargeable : ne pas en créer.
  - après une modification de `.env`, relancer `composer dump-env dev`.
- Après un `cache:clear`, rendre `var/` accessible à Apache : `chmod -R a+rwX var`.

## Architecture

Le code est rangé par contexte (Identity, Catalog, Ordering, Shared), puis par couche (Domain, Application, Infrastructure). Explications détaillées : [architecture-ddd.md](architecture-ddd.md).
