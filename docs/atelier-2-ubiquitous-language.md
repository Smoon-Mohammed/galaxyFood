# FoodGalaxy – Atelier 2 : Ubiquitous Language

> Sources : fiche contexte, Atelier 1 partie 2 (mois 2 à 6 + note de la comptabilité).
> État du code au 17/12/2026 : la v1 (mois 1), les value objects (atelier 3) et le renommage du glossaire sont en place.
> La colonne « Nom dans votre code aujourd'hui » donne le nom réellement utilisé ; « — » veut dire que la notion n'existe pas encore (mois 2 à 6).
> Quand les deux colonnes diffèrent, c'est un écart à corriger (voir le bilan).
> **Numérotation :** les règles trouvées par l'équipe s'appellent E1 à E16. Les numéros R sont réservés à la liste officielle distribuée après la restitution (voir 3.7).

---

## Partie 1 : Le glossaire FoodGalaxy

### 1.1 Tableau des termes

Les termes marqués 🔴 sont **ambigus**, c'est-à-dire que leur sens change selon la personne qui parle (voir 1.2).

| Terme retenu | Définition en une phrase | Qui l'emploie | Mots à ne plus utiliser | Nom dans votre code aujourd'hui | Nom à utiliser désormais |
|---|---|---|---|---|---|
| **Client** 🔴 | Personne qui commande des plats sur le site ou l'application mobile. | Produit, support, marketing | utilisateur, consommateur, acheteur, « client de l'application » | `User` (rôle `ROLE_CUSTOMER`) | `Customer` |
| **Restaurant** 🔴 | Établissement partenaire qui prépare les plats et reçoit un versement chaque lundi. | Tous (pour la comptabilité, c'est « le client de FoodGalaxy ») | resto, partenaire, « client » (dans la bouche de la compta) | `Restaurant` | `Restaurant` |
| **Livreur** | Coursier recruté par FoodGalaxy qui récupère le repas au restaurant et le livre au client. | Opérations, support | coursier, rider, chauffeur | `Courier` | `Courier` |
| **Plat** | Article de la carte d'un restaurant, avec un prix de carte. | Restaurant, client | produit, article, item | `Dish` | `Dish` |
| **Carte** | Liste des plats proposés par un restaurant, avec leurs prix. | Restaurant, client | menu, catalogue | `Restaurant::getAvailableMenu()` + `MenuSection` | `Menu` |
| **Panier** | Sélection de plats d'un client qui n'est pas encore une commande. | Produit, client | commande en cours, brouillon | `Cart` | `Cart` |
| **Commande** | Panier validé et payé par le client, à traiter par un restaurant. | Tous | ordre, achat | `Order` | `Order` |
| **Passer commande** 🔴 | Action du client qui transforme son panier en commande et déclenche le paiement. | Client, produit, API mobile | « valider » (le panier), « confirmer » | `PlaceOrder` / `Order::place()` | `PlaceOrder` (commande) / `OrderPlaced` (événement) |
| **Accepter la commande** 🔴 | Action du restaurant qui s'engage à préparer la commande, dans un délai de 3 minutes. | Restaurant, opérations | « valider » (la commande), confirmer | `AcceptOrder` / `Order::accept()` | `AcceptOrder` / `OrderAccepted` |
| **Délai d'acceptation** | Les 3 minutes dont dispose le restaurant pour accepter une commande. | Opérations, restaurant | timeout, délai de validation | `Order::getAcceptanceDeadline()` | `AcceptanceDeadline` |
| **Commande expirée** | Commande non acceptée par le restaurant dans le délai d'acceptation. | Opérations, système | « annulée au bout de 3 min », timeout | `CancellationCause::Expired` | `OrderExpired` |
| **Commande annulée** 🔴 | Commande définitivement arrêtée **avant** que le livreur ait récupéré le repas, qui ne sera pas livrée. Elle n'est versée au restaurant que s'il l'avait déjà acceptée (mois 7). | Tous (avec des sens différents, voir 1.2) | « annulée » pour dire expirée, refusée ou non comptée | `OrderCancelled` + `CancellationCause` + `CancellationReason` | `OrderCancelled` (avec un motif `CancellationReason`) |
| **Motif d'annulation** | Raison choisie par le client quand il annule : attente trop longue, erreur dans sa commande, ou autre raison. | Client, support | cause, excuse | `CancellationReason` | `CancellationReason` |
| **Livreur attribué** | Un livreur disponible est associé à une commande acceptée. | Opérations, livreur | assigné, dispatché | `Delivery::assignTo()` | `CourierAssigned` |
| **Repas récupéré** | Le livreur a pris le repas au restaurant. | Livreur, restaurant | emporté, pick-up | `PickUpMeal` / `Order::pickUp()` | `MealPickedUp` |
| **Livraison déclarée** | Le livreur a indiqué dans son application qu'il a remis le repas, ce qui ne suffit pas encore pour que la commande soit livrée. | Livreur | « livré » (côté app livreur) | `CompleteDelivery` | `DeliveryCompleted` |
| **Commande livrée** 🔴 | Le livreur a remis le repas au client et FoodGalaxy l'a enregistré. | Livreur, opérations, compta | « marquée livrée dans l'app » | `OrderStatus::Delivered` | `OrderDelivered` |
| **Course** 🔴 | Trajet d'un livreur pour une commande, du restaurant jusqu'au client. | Livreur, opérations | livraison (au sens du trajet), mission | `Delivery` | `Delivery` |
| **Frais de livraison** | Montant fixe de 2,99 € payé par le client pour chaque commande. | Produit, compta | livraison (au sens du prix), port | `OrderAmounts::deliveryFee` | `DeliveryFee` |
| **Code promo** | Code saisi par le client qui donne droit à une réduction (ex. PIZZA5). | Marketing, client | coupon, bon, voucher | `PromoCode` | `PromoCode` |
| **Réduction** | Montant retiré du montant des plats grâce à un code promo, jamais sur les frais de livraison, et payé par FoodGalaxy. | Marketing, compta | remise, promo, discount | `OrderAmounts::discount` | `Discount` |
| **Prix de carte** | Prix d'un plat tel que fixé par le restaurant, avant toute réduction. | Restaurant, compta | prix normal, prix public | `Dish::price` (un `Money`) | `Dish::price` |
| **Montant des plats** | Somme des plats d'une commande au prix de carte, soit ce que vaut la commande pour le restaurant. | Compta, restaurant | « total » | `Order::dishesAmount` | `DishesAmount` |
| **Montant payé** | Ce que paie le client : montant des plats − réduction + frais de livraison. | Client, produit, paiement | « total », prix TTC | `OrderAmounts::amountPaid()` | `AmountPaid` |
| **Commission** | Pourcentage (15 % par défaut, moins selon contrat) prélevé au restaurant sur le montant des plats, jamais sur la livraison. | Compta | frais, marge, com' | — | `Commission` (taux : `CommissionRate`) |
| **Revenu FoodGalaxy** | Ce que gagne FoodGalaxy sur une commande : commission − réduction. | Compta, direction | « total », marge, gain | — | `PlatformRevenue` |
| **Paiement** 🔴 | Encaissement du montant payé par le client via le prestataire de paiement. | Client, paiement | « payée » (sans préciser qui), règlement | — | `Payment` / `PaymentCaptured` |
| **Remboursement** | Restitution au client du montant payé. | Support, paiement | annulation du paiement, avoir | — | `Refund` / `CustomerRefunded` |
| **Versement** 🔴 | Virement du lundi à un restaurant : montant des plats des commandes livrées de la semaine − commission. | Compta, restaurant | « payer le restaurant », reversement, paiement | — | `Payout` |
| **Rémunération de course** | Somme due au livreur pour une course effectuée. | Opérations, livreur | « la course compte », paie | — | `CourierEarning` |
| **Dédommagement du livreur** | 2 € versés au livreur déjà attribué quand le client annule. | Opérations, livreur | rémunération, prime | `Delivery::courierCompensation` | `CourierCompensation` |
| **Réclamation** | Plainte du client après la livraison, par exemple un repas froid. Ce n'est pas une annulation. | Support | annulation, remboursement | — | `Complaint` |
| **Espace restaurant** | Interface où le restaurant reçoit et accepte ses commandes. | Restaurant, opérations | back-office, dashboard, tablette | `RestaurateurController` (/espace-restaurant) | `RestaurantPortal` |
| **Application livreur** 🔴 | Application où le livreur voit ses courses et déclare la livraison. | Livreur, opérations | « l'application » | `CourierController` (/espace-livreur) | `CourierApp` |
| **Application mobile client** 🔴 | Application du client, réalisée par une autre entreprise, qui passe par l'API FoodGalaxy. | Produit, prestataire externe | « l'application », l'appli | API `/api/v1` (`ApiOrderController`) | `CustomerApp` (canal `mobile`) |
| **Canal** | Origine d'une commande : site ou application mobile client, avec les mêmes règles dans les deux cas. | Produit | plateforme, support | — | `SalesChannel` (`web`, `mobile`) |

### 1.2 Mots ambigus (post-its rouges)

> Règle : **un terme, un seul sens, un seul nom dans le code.** Si un même mot désigne deux choses, il faut deux termes.

| Mot ambigu | Sens n°1 → qui | Sens n°2 → qui | Sens n°3 → qui | Termes retenus |
|---|---|---|---|---|
| 🔴 **total** | Ce que paie le client → client, produit, paiement | Ce que vaut la commande pour le restaurant → restaurant, compta | Ce que gagne FoodGalaxy → compta, direction | `AmountPaid` / `DishesAmount` / `PlatformRevenue` (« total » est interdit) |
| 🔴 **client** | Personne qui commande → produit, support, marketing | Restaurant (qui paie la commission) → comptabilité | — | `Customer` / `Restaurant` |
| 🔴 **annulée** | Expirée après 3 min sans réponse → système, opérations | Le client a été remboursé → client, support | « N'existe plus dans mon espace, je ne serai pas payé » → restaurant ; « la course ne compte pas » → livreur | `OrderExpired`, `OrderCancelled` + motif, `CustomerRefunded` (3 faits distincts) |
| 🔴 **livrée** | Le livreur a appuyé sur « livré » dans son app → livreur | La commande est terminée et entre dans le versement → compta, FoodGalaxy | — | `DeliveryCompleted` (déclaration du livreur) / `OrderDelivered` (fait enregistré par la commande) |
| 🔴 **payée** | Le client a payé → client, paiement | Le restaurant a reçu son versement → restaurant, compta | Le livreur est rémunéré pour sa course → livreur | `PaymentCaptured` / `PayoutSent` / `CourierEarning` |
| 🔴 **valider** | Le client valide son panier (passer commande) → client, produit | Le restaurant valide la commande (accepter) → restaurant, opérations | — | `PlaceOrder` / `AcceptOrder` (« valider » est interdit) |
| 🔴 **application** | Application mobile client → produit, prestataire | Application livreur → livreur | Toute la plateforme FoodGalaxy (« clients de l'application ») → compta | `CustomerApp` / `CourierApp` / « FoodGalaxy » |
| 🔴 **livraison** | Le trajet du livreur → livreur, opérations | Les 2,99 € de frais → produit, compta | — | `Delivery` (course) / `DeliveryFee` |

---

## Partie 2 : La vie d'une commande

Légende : 🟧 Événement · 🟦 Action · 🟨 Acteur · 🟪 Règle auto · 🩷 Système externe · 🟥 Point chaud

### 2.1 Frise (de gauche à droite, faits au passé)

| # | Ce qui le provoque | 🟧 Événement |
|---|---|---|
| 1 | 🟨 Client → 🟦 Ajouter un plat (site ou 🩷 App mobile client via API) | **Plat ajouté au panier** |
| 2 | 🟨 Client → 🟦 Appliquer un code promo | **Code promo appliqué** |
| 3 | 🟨 Client → 🟦 Passer commande | **Commande passée** |
| 4 | 🩷 Prestataire de paiement | **Paiement encaissé** |
| 5 | 🟪 Quand le paiement est encaissé | **Commande transmise au restaurant** |
| 6a | 🟨 Restaurant → 🟦 Accepter la commande | **Commande acceptée** |
| 6b | 🟪 Quand 3 minutes passent sans acceptation | **Commande expirée** → **Commande annulée** |
| 7b | 🟪 Quand une commande est annulée → 🩷 Prestataire de paiement | **Client remboursé** |
| 8b | 🟪 Quand une commande est annulée | **Code promo rendu au client** *(fait manquant aujourd'hui)* |
| 9b | 🟪 Quand une commande est annulée | **Restaurant prévenu de l'annulation** *(fait manquant aujourd'hui)* |
| 7a | 🟪 Quand une commande est acceptée | **Livreur attribué** |
| 8a | 🟨 Restaurant → 🟦 Signaler que la commande est prête | **Commande prête** |
| 9a | 🟨 Livreur → 🟦 Récupérer le repas | **Repas récupéré** |
| 10a | 🟨 Livreur → 🟦 Déclarer la livraison (🩷/app livreur) | **Commande livrée** |
| 11 | 🟪 Quand une commande est livrée | **Commission calculée** |
| 12 | 🟪 Quand une commande est livrée | **Rémunération de course enregistrée** |
| 13 | 🟪 Chaque lundi → 🩷 Banque | **Versement effectué au restaurant** |

```mermaid
flowchart LR
  A[Plat ajouté au panier] --> B[Code promo appliqué] --> C[Commande passée] --> D[Paiement encaissé] --> E[Commande transmise au restaurant]
  E --> F{3 min}
  F -- Restaurant accepte --> G[Commande acceptée] --> H[Livreur attribué] --> I[Commande prête] --> J[Repas récupéré] --> K[Commande livrée] --> L[Commission calculée] --> M[Versement effectué au restaurant]
  F -- pas de réponse --> X[Commande expirée] --> Y[Commande annulée] --> Z1[Client remboursé]
  Y --> Z2[Code promo rendu]
  Y --> Z3[Restaurant prévenu]
  Y --> Z4[Livreur prévenu]
```

---

## Partie 3 : Le samedi soir

### 3.1 La frise **réelle** du samedi (ce qui s'est passé)

```
Commande passée → Livreur attribué (trop tôt !) → [restaurant cuisine sans accepter]
→ Commande expirée (3 min) → Commande annulée → Client remboursé
→ Repas récupéré (impossible !) → Commande livrée (impossible !)
```

### 3.2 Les quatre messages placés sur la frise

| Message | Où sur la frise | 🟥 Post-its rouges |
|---|---|---|
| **M1** – Client livré **et** remboursé, son code PIZZA5 ne marche plus | Entre *Commande annulée* et *Commande livrée* | 🟥1 « Commande livrée » suit « Commande annulée » : ces deux faits ne devraient jamais se suivre. 🟥2 Il manque le fait « Code promo rendu au client » après l'annulation. |
| **M2** – Sakura a préparé 40 commandes, affichées annulées, personne ne l'a prévenu, sera-t-il payé ? | Entre *Commande transmise* et *Commande expirée* | 🟥3 Le restaurant n'est pas prévenu que le délai court puis que la commande est expirée. 🟥4 Le restaurant cuisine sans avoir accepté : l'action physique et le fait enregistré divergent. 🟥5 On ne sait pas si une commande annulée puis livrée entre dans le versement. |
| **M3** – Livreur : 6 livraisons « livrées » dans son app, « annulées » chez FoodGalaxy ; ses courses comptent-elles ? | Entre *Commande annulée* et *Repas récupéré* | 🟥6 Le livreur n'est pas prévenu de l'annulation. 🟥7 Deux statuts concurrents (app livreur et FoodGalaxy) : il n'y a pas de source unique de vérité. 🟥8 On ne sait pas si une course sur commande annulée est rémunérée. |
| **M4** – Client : « votre livreur arrive » sur une commande jamais acceptée, le livreur n'est jamais venu | Entre *Commande passée* et *Commande acceptée* | 🟥9 « Livreur attribué » arrive avant « Commande acceptée ». 🟥10 Le client reçoit une information de livraison sur une commande non acceptée. 🟥11 Le client n'est pas prévenu quand la commande expire. |

### 3.3 Règles numérotées (une condition, une source)

| N° | Règle | Source | Évite |
|---|---|---|---|
| **E1** | Si la commande n'est pas acceptée, aucun livreur ne lui est attribué. | Mois 5 + samedi M4 | 🟥9 |
| **E2** | Si la commande n'est pas acceptée, le client ne voit aucun message de livraison. | Samedi M4 | 🟥10 |
| **E3** | Si la commande est annulée, elle ne peut plus être livrée. | Samedi M1, M3 | 🟥1 |
| **E4** | Si la commande est annulée, le livreur attribué est prévenu immédiatement et sa course est arrêtée. | Samedi M3 | 🟥6 |
| **E5** | Si la commande est annulée, le restaurant est prévenu dans son espace restaurant. | Samedi M2 | 🟥3 |
| **E6** | Si la commande est annulée, le client est prévenu. | Samedi M4 | 🟥11 |
| **E7** | Si la commande est annulée, le code promo utilisé est rendu au client. *Précisé au mois 7 : seulement si le restaurant n'avait pas encore accepté.* | Mois 2 + samedi M1 | 🟥2 |
| **E8** | Si 2 minutes passent sans acceptation, le restaurant reçoit une alerte. | Mois 4 + samedi M2 | 🟥3, 🟥4 |
| **E9** | Si le repas a été récupéré, la commande ne peut plus expirer ni être annulée automatiquement. | Samedi (scénario) | 🟥1 |
| **E10** | Si le livreur déclare une livraison, elle n'est enregistrée que si la commande est au statut « repas récupéré ». | Mois 5 + samedi M3 | 🟥7 |
| **E11** | Si la commande est livrée, son montant des plats moins la commission entre dans le versement du lundi. | Note compta | 🟥5 |
| **E12** | Si la commande est annulée, elle n'entre pas dans le versement. *Précisé au mois 7 : sauf si le client l'annule après l'acceptation.* | Note compta | 🟥5 |
| **E13** | Si le restaurant n'a pas accepté dans les 3 minutes, la commande expire. | Mois 4 | (règle existante, reformulée) |
| **E14** | Si la commande expire, le client est remboursé du montant payé. | Mois 4 | (règle existante) |
| **E15** | Si un code promo est appliqué, la réduction porte sur le montant des plats, jamais sur les frais de livraison. | Mois 2 | (règle existante) |
| **E16** | Si la commande est livrée, la commission est calculée sur le montant des plats au prix de carte, avec le taux du contrat du restaurant. | Note compta | (règle existante) |

### 3.4 User stories couvrant les règles

| US | Story | Règles couvertes |
|---|---|---|
| US1 | En tant que **restaurant**, je veux accepter une commande dans mon espace avant de la cuisiner, afin qu'elle me soit attribuée et payée. | E13, E8 |
| US2 | En tant que **restaurant**, je veux être alerté quand il reste 1 minute pour accepter, afin de ne pas perdre la commande. | E8 |
| US3 | En tant que **restaurant**, je veux être prévenu quand une commande est annulée, afin de ne pas la préparer. | E5 |
| US4 | En tant que **livreur**, je veux recevoir une course seulement pour une commande acceptée, afin de ne pas me déplacer pour rien. | E1 |
| US5 | En tant que **livreur**, je veux être prévenu immédiatement si la commande de ma course est annulée, afin de ne pas récupérer le repas. | E4, E3 |
| US6 | En tant que **livreur**, je veux déclarer la livraison seulement après avoir récupéré le repas, afin que ma course soit comptée. | E10, E9 |
| US7 | En tant que **client**, je ne veux voir « votre livreur arrive » que si le restaurant a accepté ma commande. | E2 |
| US8 | En tant que **client**, je veux être prévenu et remboursé si ma commande est annulée. | E6, E14 |
| US9 | En tant que **client**, je veux récupérer mon code promo si ma commande est annulée, afin de pouvoir le réutiliser. | E7 |
| US10 | En tant que **client** (site ou app mobile), je veux que mon code promo réduise le prix des plats mais pas la livraison. | E15 |
| US11 | En tant que **comptable**, je veux que seules les commandes livrées entrent dans le versement du lundi, afin de payer les restaurants correctement. | E11, E12 |
| US12 | En tant que **comptable**, je veux que la commission soit calculée avec le taux du contrat de chaque restaurant. | E16 |

Toutes les règles E1 à E16 sont couvertes par au moins une user story.

### 3.5 Qui décide qu'une commande est annulée, livrée ou payée ?

> Réponse au fondateur : **une seule autorité par statut**, et aucun autre système n'a le droit de changer ce statut. Les autres groupes **réagissent** aux faits publiés.

| Statut | Qui le déclenche | Qui le **décide** (seul à pouvoir l'enregistrer) | Responsable FoodGalaxy |
|---|---|---|---|
| **Annulée** | Expiration à 3 min (auto), client | La **Commande** (contexte Commande), uniquement tant que le repas n'est pas récupéré (E9) | Responsable des opérations |
| **Livrée** | Le livreur, depuis son application | La **Commande**, qui accepte la déclaration du livreur seulement si le repas a été récupéré (E10). L'app livreur *propose*, la Commande *décide*. | Responsable des opérations |
| **Payée par le client** | Le prestataire de paiement | Le contexte **Paiement** (`PaymentCaptured`, `CustomerRefunded`) | Responsable financier |
| **Versée au restaurant** | Le lundi, automatiquement | La **Comptabilité**, à partir du seul fait `OrderDelivered` (E11, E12) | Comptable |

### 3.6 Points flous et hypothèses

| Point flou | Hypothèse | Justification |
|---|---|---|
| Faut-il reverser au restaurant les 212 commandes du samedi ? | **Oui** : on les régularise en « livrées » et on les verse ; FoodGalaxy absorbe le remboursement déjà fait aux clients. | Le restaurant a préparé et le livreur a livré : l'erreur vient du système de FoodGalaxy, pas d'eux. |
| Les courses du samedi sont-elles rémunérées au livreur ? | **Oui**, toute course où le repas a été récupéré est rémunérée. | Le livreur a fait le travail et n'avait pas été prévenu (E4 n'existait pas). |
| Où est le taux de commission « parfois moins selon contrat » ? | Un taux par restaurant (`CommissionRate`), 15 % par défaut. | La note compta parle du contrat du restaurant. |
| Un code promo est-il à usage unique par client ? | Oui, un usage par client. | « Son code PIZZA5 ne fonctionne plus » laisse penser qu'il était consommé. |
| Que se passe-t-il si la réduction dépasse le montant des plats ? | Elle est plafonnée au montant des plats ; la livraison reste due. | Mois 2 : la réduction ne touche jamais la livraison. |
| Le restaurant peut-il refuser une commande ? | ~~Oui, explicitement~~ **Non** (R16c) : il ne répond pas et la commande est annulée au bout de 3 minutes. | Décision officielle de FoodGalaxy, qui remplace notre hypothèse. |


### 3.7 La numérotation officielle (document « Les nouvelles règles »)

À utiliser partout désormais, dans le code comme sur le board.

| N° | Règle officielle | Chez nous |
|---|---|---|
| **R8** (précisée) | Le minimum de commande porte sur les plats, avant la réduction, sans la livraison. | — |
| **R13** | Les frais de livraison sont de 2,99 € par commande. | glossaire |
| **R14a** | Un code promo retire un montant fixe en euros. | glossaire |
| **R14b** | La réduction porte sur les plats, jamais sur la livraison. | E15 |
| **R14c** | Au pire, les plats sont gratuits ; la livraison reste payante. | hypothèse 3.6 |
| **R14d** | Un seul code par commande. | — |
| **R15** | L'application mobile passe commande, codes promo compris, exactement comme le site. | — |
| **R16a** | Le restaurant doit accepter chaque commande. | US1 |
| **R16b** | Sans réponse du restaurant en 3 minutes, la commande est annulée et le client remboursé. | E13, E14 |
| **R16c** | Le restaurant ne peut pas refuser : il ne répond pas. | remplace l'hypothèse 3.6 |
| **R17** | Dès qu'une commande est passée, un livreur disponible lui est attribué. | **contredite par E1** : c'est une cause du samedi soir. Le code attribue le livreur après l'acceptation. |
| **R18** | Le livreur indique quand il a livré. | E10 |

Le remboursement lui-même est hors périmètre : on le considère comme fait. Les règles R20 à R24 (samedi soir) sont dans le corrigé de l'atelier 2 : **à recopier ici**, en face de nos E1 à E10.

---

## Partie 4 : Le contexte

### 4.1 Groupes (bounded contexts) et responsables

| Groupe | Post-its qu'il contient | Responsable FoodGalaxy |
|---|---|---|
| **Prise de commande** | Plat ajouté au panier, Code promo appliqué, Commande passée, Commande annulée/livrée (statut), canal web/mobile | Responsable produit |
| **Promotions** | Code promo créé, Code promo appliqué, Code promo rendu | Responsable marketing |
| **Restaurant** | Commande transmise, Commande acceptée/refusée/expirée, Commande prête, Restaurant prévenu, carte, prix de carte | Responsable des partenariats restaurants |
| **Livraison** | Livreur attribué, Repas récupéré, Livraison déclarée, Livreur prévenu, Course | Responsable des opérations (logistique) |
| **Paiement** | Paiement encaissé, Client remboursé | Responsable financier (+ 🩷 prestataire de paiement) |
| **Comptabilité** | Commission calculée, Rémunération de course enregistrée, Versement effectué | Comptable |

### 4.2 Sens de chaque mot rouge dans chaque groupe

| Mot rouge | Prise de commande | Promotions | Restaurant | Livraison | Paiement | Comptabilité |
|---|---|---|---|---|---|---|
| **total** | `AmountPaid` (ce que paie le client) | — | `DishesAmount` (valeur pour le restaurant) | — | `AmountPaid` encaissé | `PlatformRevenue` (commission − réduction) |
| **client** | `Customer` (la personne qui commande) | `Customer` | `Customer` (destinataire du repas) | `Customer` (adresse de livraison) | `Customer` (titulaire du moyen de paiement) | **`Restaurant`** (client de FoodGalaxy) |
| **annulée** | Statut final de la commande | Déclenche « code rendu » | « Ne pas préparer » | « Course arrêtée » | Déclenche le remboursement | « Ne pas verser » |
| **livrée** | `OrderDelivered` (statut final) | — | — | `DeliveryCompleted` (déclaration du livreur) | — | Déclenche commission + versement |
| **payée** | — | — | `PayoutSent` (j'ai reçu mon versement) | `CourierEarning` | `PaymentCaptured` | `PayoutSent` |
| **valider** | `PlaceOrder` | — | `AcceptOrder` | — | — | — |
| **application** | `CustomerApp` (canal mobile) | — | — | `CourierApp` | — | « FoodGalaxy » dans son ensemble |
| **livraison** | `DeliveryFee` | (hors réduction) | — | `Delivery` (course) | inclus dans `AmountPaid` | exclue de la commission |

### 4.3 Flèches entre groupes (quel fait intéresse quel groupe)

```mermaid
flowchart LR
  PC[Prise de commande<br/>Resp. produit]
  PR[Promotions<br/>Resp. marketing]
  RE[Restaurant<br/>Resp. partenariats]
  LI[Livraison<br/>Resp. opérations]
  PA[Paiement<br/>Resp. financier]
  CO[Comptabilité<br/>Comptable]

  PC -- Commande passée --> PA
  PA -- Paiement encaissé --> PC
  PC -- Commande transmise --> RE
  RE -- Commande acceptée / expirée --> PC
  PC -- Commande acceptée --> LI
  PC -- Commande annulée --> LI
  PC -- Commande annulée --> RE
  PC -- Commande annulée --> PA
  PC -- Commande annulée --> PR
  PR -- Code promo appliqué --> PC
  LI -- Repas récupéré / Livraison déclarée --> PC
  PC -- Commande livrée --> CO
  LI -- Course effectuée --> CO
  PA -- Client remboursé --> CO
```

Le point central : **seule la Prise de commande change le statut de la commande.** Restaurant et Livraison lui envoient des faits ; elle décide (E3, E9, E10) puis publie le résultat aux autres.

---

## Bilan à présenter

- **Règles** : 16 (E1 à E16), chacune avec une condition et une source.
- **User stories** : 12 (US1 à US12), toutes les règles sont couvertes.
- **Un point flou + hypothèse** : les 212 commandes du samedi sont reversées au restaurant, car le restaurant et le livreur ont fait leur travail et l'erreur vient du système.
- **Mots ambigus** : total, client, annulée, livrée, payée, valider, application, livraison.
- **Le fait qui manquait le samedi soir** : « Commande acceptée » **avant** « Livreur attribué » (et « Livreur prévenu de l'annulation »).
  **La règle qui l'aurait évité** : **E1** (si la commande n'est pas acceptée, aucun livreur ne lui est attribué) et **E3** (si la commande est annulée, elle ne peut plus être livrée).
- **Groupes reliés** : 6 groupes, reliés par les flèches du schéma 4.3.
- **Écarts entre le code et le glossaire** : `Product` → `Dish` et `Order::total` → `dishesAmount` sont corrigés. Il reste `User` : c'est le compte de connexion, commun au client, au restaurateur et aux opérations, et non le client seul.
