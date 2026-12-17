# FoodGalaxy : architecture DDD

Support pour l'oral. Le code est rangé **d'abord par contexte métier, puis par couche**.

## 1. En une phrase

Chaque partie du métier (les comptes, les restaurants et leurs cartes, la commande) a son propre dossier. Dans chaque dossier, on sépare **les règles** (Domain), **les cas d'usage** (Application) et **la technique** (Infrastructure : contrôleurs, base de données, session).

## 2. Les contextes (bounded contexts)

Ils viennent de la partie 4 de l'atelier 2 : on a regroupé les mots et les règles qui vont ensemble.

| Contexte | Ce qu'il gère | Qui l'utilise |
|---|---|---|
| `Identity` | Les comptes : client, restaurateur, livreur, opérations. Inscription, connexion. | Tout le monde |
| `Catalog` | Les restaurants, leur ouverture, leur carte (plats, prix, rubriques). | Restaurateur, opérations, client (lecture) |
| `Ordering` | Le panier et la commande. | Client, restaurateur et opérations (lecture) |
| `Delivery` | Les livreurs et leurs courses. | Livreur, opérations |
| `Promotion` | Les codes promo et qui les a déjà utilisés. | Marketing, client |
| `Shared` | Ce qui sert à tous : les montants en centimes (`Money`), les données de démo. | Tous les contextes |

Le mot « commande » n'a de sens que dans `Ordering`, et le mot « carte » que dans `Catalog`. C'est l'idée du langage commun de l'atelier 2 : chaque mot a un seul sens dans son contexte.

## 3. Les trois couches

| Couche | Rôle | Exemple dans FoodGalaxy |
|---|---|---|
| **Domain** | Les règles du métier. Du PHP pur : pas de base de données, pas de HTTP. | `Order::place()` refuse une commande sous le minimum ou dans un restaurant fermé. |
| **Application** | Les cas d'usage : ce que l'utilisateur veut faire. Ils enchaînent les étapes sans contenir de règle. | `PlaceOrder` : lire le panier, appeler `Order::place()`, enregistrer, vider le panier. |
| **Infrastructure** | La technique : contrôleurs, persistance (Doctrine), session, formulaires, Twig. Les commandes console aussi. | `CartController`, `DoctrineOrderRepository`, `SessionCartRepository`. |

**Règle de dépendance :** Infrastructure → Application → Domain, jamais dans l'autre sens. Le domaine ne connaît ni Doctrine ni les contrôleurs. Vérification possible à tout moment :

```bash
grep -rn "^use " src/*/Domain | grep -E "Infrastructure|Application|Doctrine\\\\ORM"
```

Cette commande ne renvoie rien.

## 4. L'arborescence

```
src/
├── Identity/                      comptes
│   ├── Domain/                    User, Email, AccessToken, UserRepository et AccessTokenRepository (interfaces), EmailAlreadyUsed
│   ├── Application/               RegisterCustomer, OpenMobileSession, CloseMobileSession, AccountData, PasswordHasher (interface)
│   └── Infrastructure/
│       ├── Controller/            SecurityController, RegistrationController, ApiAccountController
│       ├── Form/                  AccountType
│       ├── Persistence/           DoctrineUserRepository, DoctrineAccessTokenRepository + Mapping/*.orm.xml
│       └── Security/              SymfonyPasswordHasher, MobileTokenHandler, MobileLoginHandler
├── Catalog/                       restaurants et cartes
│   ├── Domain/                    Restaurant, Dish, MenuSection, RestaurantRepository, DishRepository
│   ├── Application/               CreateRestaurant, CreateRestaurateurAccount, ToggleRestaurantOpening,
│   │                              AddDish, ChangeDish, ToggleDishAvailability, RestaurantData, DishData
│   └── Infrastructure/
│       ├── Controller/            HomeController, RestaurantController, RestaurateurController, AdminRestaurantController,
│       │                          ApiRestaurantController
│       ├── Form/                  RestaurantType, DishType
│       ├── Persistence/           DoctrineRestaurantRepository, DoctrineDishRepository + Mapping/*.orm.xml
│       ├── Security/              CurrentRestaurant (le restaurant du restaurateur connecté)
│       └── Twig/                  CuisineExtension (pictogramme et teinte par type de cuisine)
├── Ordering/                      panier et commande
│   ├── Domain/                    Cart, Order, OrderLine, CartRepository, OrderRepository,
│   │                              OrderAmounts, OrderStatus, CancellationCause, CancellationReason, OrderAccepted et OrderCancelled (événements),
│   │                              OrderActionRefused, OrderRefused, CartBelongsToAnotherRestaurant, DishCannotBeOrdered
│   ├── Application/               AddToCart, ChangeCartQuantity, ClearCart, ApplyPromoCode, RemovePromoCode, ViewCart, CartView, PlaceOrder,
│   │                              AcceptOrder, CancelOrder, ExpireUnansweredOrders, RecordMealPickedUp, RecordDelivery
│   └── Infrastructure/
│       ├── Controller/            CartController, CustomerOrderController, RestaurateurOrderController, AdminOrderController,
│       │                          ApiOrderController
│       ├── Persistence/           DoctrineOrderRepository + Mapping/Order.orm.xml, OrderLine.orm.xml
│       ├── Console/               ExpireOrdersCommand (app:commandes:expirer)
│       ├── Event/                 ExpireOrdersBeforeShowingThem
│       ├── Session/               SessionCartRepository (site), CartRepositoryByChannel (site ou mobile)
│       └── Twig/                  CartExtension (le compteur du panier)
├── Delivery/                      livreurs et courses
│   ├── Domain/                    Courier, CourierStatus, Delivery (la course), DeliveryStatus, DeliveryRefused,
│   │                              CourierRepository, DeliveryRepository
│   ├── Application/               RequestDelivery, AssignCourier, AssignWaitingDeliveries, PickUpMeal, CompleteDelivery,
│   │                              StopDelivery, ToggleDuty, CreateCourierAccount
│   └── Infrastructure/
│       ├── Controller/            CourierController (espace livreur), AdminCourierController
│       ├── Event/                 WhenOrderAccepted, WhenOrderCancelled
│       ├── Persistence/           DoctrineCourierRepository, DoctrineDeliveryRepository + Mapping/*.orm.xml
│       └── Twig/                  DeliveryExtension (la course d'une commande)
├── Promotion/                     codes promo
│   ├── Domain/                    PromoCode, Promotion, PromoCodeUse, PromoCodeRefused, PromotionRepository, PromoCodeUseRepository
│   ├── Application/               LaunchPromotion, GivePromoCodeBack
│   └── Infrastructure/
│       ├── Console/               LaunchPromotionCommand (app:promotion:lancer)
│       ├── Event/                 WhenOrderCancelled (réaction à l'annulation)
│       └── Persistence/           Doctrine*Repository, PromoCodeDoctrineType + Mapping/*.orm.xml
└── Shared/
    ├── Domain/                    Money, RecordsEvents
    ├── Application/               Transaction, EventPublisher (interfaces)
    └── Infrastructure/            Twig/MoneyExtension, DataFixtures/AppFixtures, Routing/EntityId (forme des id dans les URL),
                                   Persistence/MoneyDoctrineType, Api/ApiError et ApiErrorListener (erreurs en JSON)
```

## 5. Exemple complet : « Passer commande »

1. **Infrastructure :** `CartController::checkout()` reçoit le POST. Il vérifie le jeton CSRF et appelle le cas d'usage. Il ne contient aucune règle.
2. **Application :** `PlaceOrder` lit le panier avec `ViewCart`, puis appelle `Order::place($client, $restaurant, $plats)`.
3. **Domain :** `Order::place()` applique les règles du mois 1 :
   - il faut un compte client ;
   - le restaurant doit être ouvert ;
   - le panier ne doit pas être vide ;
   - les plats doivent appartenir au restaurant et être disponibles ;
   - le minimum de commande doit être atteint.
   Si une règle n'est pas respectée, il lève `OrderRefused`.
4. **Application :** `PlaceOrder` enregistre la commande avec `OrderRepository::save()` et vide le panier avec `CartRepository::save()`.
5. **Infrastructure :** `DoctrineOrderRepository` écrit en base, et `SessionCartRepository` écrit dans la session. Le contrôleur redirige vers la page de la commande, ou affiche le message de `OrderRefused`.

## 6. Ports et adaptateurs

Un **port** est une interface déclarée par le domaine ou l'application : « j'ai besoin de ça ». Un **adaptateur** est la classe de l'infrastructure qui le fait concrètement. On peut changer d'adaptateur (passer de la session à la base, ou de MySQL à autre chose) sans toucher aux règles.

| Port (ce dont on a besoin) | Adaptateur (comment c'est fait) |
|---|---|
| `Identity\Domain\UserRepository` | `DoctrineUserRepository` |
| `Identity\Domain\AccessTokenRepository` | `DoctrineAccessTokenRepository` |
| `Identity\Application\PasswordHasher` | `SymfonyPasswordHasher` |
| `Catalog\Domain\RestaurantRepository` | `DoctrineRestaurantRepository` |
| `Catalog\Domain\DishRepository` | `DoctrineDishRepository` |
| `Ordering\Domain\OrderRepository` | `DoctrineOrderRepository` |
| `Ordering\Domain\CartRepository` | `SessionCartRepository` pour le site, la requête pour le mobile (`CartRepositoryByChannel`) |
| `Delivery\Domain\CourierRepository` | `DoctrineCourierRepository` |
| `Delivery\Domain\DeliveryRepository` | `DoctrineDeliveryRepository` |
| `Promotion\Domain\PromotionRepository` | `DoctrinePromotionRepository` |
| `Promotion\Domain\PromoCodeUseRepository` | `DoctrinePromoCodeUseRepository` |
| `Shared\Application\Transaction` | `DoctrineTransaction` |
| `Shared\Application\EventPublisher` | `SymfonyEventPublisher` |

Symfony relie chaque interface à sa seule implémentation tout seul (autowiring). `CartRepository` en a deux : `CartRepositoryByChannel` est désigné par `#[AsAlias]`. Les tests, eux, peuvent brancher de faux adaptateurs en mémoire. C'est ce que fait `tests/Unit/RegisterCustomerTest.php` : il teste l'inscription sans base de données.

## 7. Ce qui a changé par rapport à la première version

| Avant | Après | Pourquoi |
|---|---|---|
| Rangement technique : `Entity/`, `Controller/`, `Repository/`, `Form/` | Rangement par contexte, puis par couche | On retrouve tout ce qui concerne la commande dans `Ordering/`. |
| Annotations Doctrine `#[ORM\...]` dans les entités | Mapping en XML dans `Infrastructure/Persistence/Mapping/` | Le domaine ne dépend plus de la base de données. |
| Les formulaires remplissaient directement les entités (setters) | Ils remplissent des objets de saisie (`AccountData`, `DishData`, `RestaurantData`) que les cas d'usage reçoivent | Une entité ne peut plus être dans un état invalide : plus de `setPrice()`, mais `changePrice()` qui refuse un prix nul. |
| La logique était dans les contrôleurs (ouvrir le restaurant, calculer le panier…) | Un cas d'usage par action | Les contrôleurs ne font plus que traduire HTTP. |
| Unicité de l'email vérifiée par `UniqueEntity` (Doctrine) | Vérifiée par le cas d'usage, qui lève `EmailAlreadyUsed` | C'est une règle métier, pas une contrainte technique. |
| Formulaire d'inscription vide → erreur 500 | Messages « obligatoire » sur chaque champ | Bug trouvé pendant la réorganisation. |

La base de données n'a pas changé : `doctrine:schema:validate` confirme que le mapping XML produit exactement le même schéma, donc aucune migration n'a été nécessaire.

## 7 bis. Les value objects (atelier 3)

Une valeur fausse ne peut pas exister : elle est vérifiée à la création, pas dans chaque formulaire. Aucune ne change après sa création.

| Value object | Refuse | Remet en forme tout seul | Sert à |
|---|---|---|---|
| `Shared\Domain\Money` | un montant négatif | — | additionner, multiplier par une quantité, comparer au minimum, afficher |
| `Identity\Domain\Email` | vide, mal formé, plus de 180 caractères | espaces autour, majuscules | reconnaître un compte |
| `Promotion\Domain\PromoCode` | moins de 3 ou plus de 20 caractères, autre chose que lettres et chiffres | espaces, minuscules | comparer le code saisi |
| `Ordering\Domain\OrderAmounts` | — | — | calculer ce que paie le client, de la même façon dans le panier et dans la commande |

En base, `MoneyDoctrineType`, `EmailDoctrineType` et `PromoCodeDoctrineType` convertissent vers de simples colonnes INT et VARCHAR.

## 8. Compromis assumés (à dire avant qu'on vous les reproche)

- **`User` implémente les interfaces de Symfony Security.** C'est la seule dépendance du domaine vers un framework. L'éviter demanderait une classe d'adaptation et un fournisseur d'utilisateurs sur mesure, pour peu de gain aujourd'hui.
- **Les contextes se référencent par objet.** Par exemple, `Order` pointe vers `Restaurant` et `User`. En DDD strict, on garderait seulement leurs identifiants. On a choisi la simplicité de Doctrine pour le mois 1 ; c'est la prochaine étape si les contextes deviennent des services séparés.
- **Les contraintes de saisie (`#[Assert\...]`) sont dans la couche Application**, sur les objets de saisie. Les vraies règles restent aussi dans le domaine (le prix > 0 est vérifié par `Dish::changePrice()`).
- **Les lectures simples ne passent pas par un cas d'usage.** Par exemple, la liste des restaurants ouverts est lue directement par le contrôleur via `RestaurantRepository`. Toutes les écritures passent par un cas d'usage.
- **`User` n'est pas renommé en `Customer`.** Le code suit le glossaire de l'atelier 2 (`Dish`, `dishesAmount`), mais `User` désigne le compte de connexion, commun au client, au restaurateur et aux opérations. Le client est un `User` créé par `User::customer()`.

## 9. Questions probables à l'oral

**Pourquoi ranger par contexte avant de ranger par couche ?**
Parce qu'on travaille sur une fonctionnalité, pas sur une couche. Pour modifier la commande, tout est dans `Ordering/`. Un contexte pourrait aussi devenir un service à part sans tout démêler.

**Quelle différence entre Domain et Application ?**
Le domaine dit *ce qui est permis* (« pas de commande sous le minimum »). L'application dit *dans quel ordre on fait les choses* (« lire le panier, créer la commande, l'enregistrer, vider le panier »).

**Où est la règle « une commande ne se modifie plus » ?**
Dans `Order` : il n'a aucun setter, son constructeur est privé, et la seule façon de le créer est `Order::place()`. Son contenu ne change plus ; seul son statut avance, par `accept()`, `expire()`, `cancelByCustomer()`, `pickUp()` ou `deliver()`, qui vérifient les règles.

**Pourquoi des interfaces pour les repositories ?**
Pour que le domaine et l'application ne dépendent pas de Doctrine. On le voit dans les tests : `RegisterCustomerTest` tourne avec un faux dépôt en mémoire.

**Qu'est-ce qu'un agrégat ici ?**
`Order` avec ses `OrderLine`. On ne crée jamais une ligne seule : tout passe par la racine `Order`, qui garantit que le montant des plats est juste au centime.

## 10. Vérifier que tout marche

```bash
cd /var/www/html/food-galaxy && php vendor/bin/phpunit
```

```bash
cd /var/www/html/food-galaxy && php bin/console doctrine:schema:validate
```

```bash
cd /var/www/html/food-galaxy && php bin/console debug:router
```

Après la réorganisation, les 28 tests unitaires d'alors passaient. Le scénario complet joué dans le navigateur passait aussi (45 vérifications sur 45 : client, restaurateur et opérations). Toutes les adresses du site sont restées les mêmes.
