<?php

namespace App\Atelier;

/**
 * Contenu du livrable de l'atelier 2 (Ubiquitous Language).
 * Source : docs/atelier-2-ubiquitous-language.md
 */
final class AtelierDeux
{
    /** @return list<array{terme: string, definition: string, qui: string, interdits: string, code: string, ambigu: bool}> */
    public static function glossaire(): array
    {
        $rows = [
            ['Client', "Personne qui commande des plats sur le site ou l'application mobile.", 'Produit, support, marketing', 'utilisateur, consommateur, acheteur', 'Customer', true],
            ['Restaurant', 'Établissement partenaire qui prépare les plats et reçoit un versement chaque lundi.', 'Tous (pour la compta : le client de FoodGalaxy)', 'resto, partenaire, « client » (compta)', 'Restaurant', true],
            ['Livreur', 'Coursier de FoodGalaxy qui récupère le repas au restaurant et le livre au client.', 'Opérations, support', 'coursier, rider', 'Courier', false],
            ['Plat', "Article de la carte d'un restaurant, avec un prix de carte.", 'Restaurant, client', 'produit, article, item', 'Dish', false],
            ['Carte', "Liste des plats d'un restaurant avec leurs prix.", 'Restaurant, client', 'menu, catalogue', 'Menu', false],
            ['Panier', "Sélection de plats d'un client qui n'est pas encore une commande.", 'Produit, client', 'commande en cours, brouillon', 'Cart', false],
            ['Commande', 'Panier validé et payé par le client, à traiter par un restaurant.', 'Tous', 'ordre, achat', 'Order', false],
            ['Passer commande', 'Action du client qui transforme son panier en commande et déclenche le paiement.', 'Client, produit, API mobile', '« valider » (le panier), confirmer', 'PlaceOrder / OrderPlaced', true],
            ['Accepter la commande', "Action du restaurant qui s'engage à préparer la commande, en 3 minutes maximum.", 'Restaurant, opérations', '« valider » (la commande), confirmer', 'AcceptOrder / OrderAccepted', true],
            ["Délai d'acceptation", 'Les 3 minutes dont dispose le restaurant pour accepter une commande.', 'Opérations, restaurant', 'timeout, délai de validation', 'AcceptanceDeadline', false],
            ['Commande expirée', "Commande non acceptée par le restaurant dans le délai d'acceptation.", 'Opérations, système', 'annulée au bout de 3 min, timeout', 'OrderExpired', false],
            ['Commande annulée', 'Commande arrêtée avant que le repas soit récupéré : ni livrée, ni versée au restaurant.', 'Tous (sens différents)', 'annulée pour dire expirée, refusée ou non comptée', 'OrderCancelled + CancellationReason', true],
            ['Livreur attribué', 'Un livreur disponible est associé à une commande acceptée.', 'Opérations, livreur', 'assigné, dispatché', 'CourierAssigned', false],
            ['Repas récupéré', 'Le livreur a pris le repas au restaurant.', 'Livreur, restaurant', 'emporté, pick-up', 'MealPickedUp', false],
            ['Livraison déclarée', "Le livreur indique dans son application qu'il a remis le repas.", 'Livreur', '« livré » (côté app livreur)', 'DeliveryCompleted', false],
            ['Commande livrée', "Le repas a été remis au client et FoodGalaxy l'a enregistré.", 'Livreur, opérations, compta', "« marquée livrée dans l'app »", 'OrderDelivered', true],
            ['Course', "Trajet d'un livreur pour une commande, du restaurant jusqu'au client.", 'Livreur, opérations', 'livraison (le trajet), mission', 'Delivery', true],
            ['Frais de livraison', 'Montant fixe de 2,99 € payé par le client pour chaque commande.', 'Produit, compta', 'livraison (le prix), port', 'DeliveryFee', false],
            ['Code promo', 'Code saisi par le client qui donne droit à une réduction (ex. PIZZA5).', 'Marketing, client', 'coupon, bon, voucher', 'PromoCode', false],
            ['Réduction', 'Montant retiré du montant des plats, jamais de la livraison, payé par FoodGalaxy.', 'Marketing, compta', 'remise, promo, discount', 'Discount', false],
            ['Prix de carte', "Prix d'un plat fixé par le restaurant, avant réduction.", 'Restaurant, compta', 'prix normal, prix public', 'MenuPrice', false],
            ['Montant des plats', 'Somme des plats au prix de carte : ce que vaut la commande pour le restaurant.', 'Compta, restaurant', '« total »', 'DishesAmount', false],
            ['Montant payé', 'Ce que paie le client : plats − réduction + frais de livraison.', 'Client, produit, paiement', '« total », prix TTC', 'AmountPaid', false],
            ['Commission', 'Pourcentage (15 % ou moins selon contrat) prélevé au restaurant sur le montant des plats.', 'Compta', 'frais, marge', 'Commission / CommissionRate', false],
            ['Revenu FoodGalaxy', 'Ce que gagne FoodGalaxy : commission − réduction.', 'Compta, direction', '« total », marge, gain', 'PlatformRevenue', false],
            ['Paiement', 'Encaissement du montant payé par le client via le prestataire de paiement.', 'Client, paiement', '« payée » (sans dire qui), règlement', 'Payment / PaymentCaptured', true],
            ['Remboursement', 'Restitution au client du montant payé.', 'Support, paiement', 'annulation du paiement, avoir', 'Refund / CustomerRefunded', false],
            ['Versement', 'Virement du lundi au restaurant : plats des commandes livrées − commission.', 'Compta, restaurant', 'payer le restaurant, reversement', 'Payout', true],
            ['Rémunération de course', 'Somme due au livreur pour une course effectuée.', 'Opérations, livreur', 'la course compte, paie', 'CourierEarning', false],
            ['Espace restaurant', 'Interface où le restaurant reçoit et accepte ses commandes.', 'Restaurant, opérations', 'back-office, dashboard', 'RestaurantPortal', false],
            ['Application livreur', 'Application où le livreur voit ses courses et déclare la livraison.', 'Livreur, opérations', '« l\'application »', 'CourierApp', true],
            ['Application mobile client', "Application du client, faite par une autre entreprise, qui passe par l'API.", 'Produit, prestataire externe', "« l'application », l'appli", 'CustomerApp', true],
            ['Canal', "Origine d'une commande : site ou application mobile, mêmes règles partout.", 'Produit', 'plateforme, support', 'SalesChannel (web, mobile)', false],
        ];

        return array_map(fn (array $r) => [
            'terme' => $r[0], 'definition' => $r[1], 'qui' => $r[2],
            'interdits' => $r[3], 'code' => $r[4], 'ambigu' => $r[5],
        ], $rows);
    }

    /** @return list<array{mot: string, sens: list<string>, termes: string}> */
    public static function motsRouges(): array
    {
        return [
            ['mot' => 'total', 'sens' => ['ce que paie le client (client, paiement)', 'ce que vaut la commande pour le restaurant (compta)', 'ce que gagne FoodGalaxy (direction)'], 'termes' => 'AmountPaid / DishesAmount / PlatformRevenue'],
            ['mot' => 'client', 'sens' => ['la personne qui commande (produit, support)', 'le restaurant (comptabilité)'], 'termes' => 'Customer / Restaurant'],
            ['mot' => 'annulée', 'sens' => ['expirée après 3 min (système)', 'client remboursé (client, support)', 'pas payé, course ne compte pas (restaurant, livreur)'], 'termes' => 'OrderExpired / OrderCancelled / CustomerRefunded'],
            ['mot' => 'livrée', 'sens' => ['le livreur a appuyé sur « livré » (livreur)', 'commande terminée, entre dans le versement (compta)'], 'termes' => 'DeliveryCompleted / OrderDelivered'],
            ['mot' => 'payée', 'sens' => ['le client a payé (paiement)', 'le restaurant a reçu son versement (compta)', 'le livreur est rémunéré (livreur)'], 'termes' => 'PaymentCaptured / PayoutSent / CourierEarning'],
            ['mot' => 'valider', 'sens' => ['le client valide son panier (client)', 'le restaurant valide la commande (restaurant)'], 'termes' => 'PlaceOrder / AcceptOrder'],
            ['mot' => 'application', 'sens' => ['app mobile client (produit)', 'app livreur (livreur)', 'toute la plateforme (compta)'], 'termes' => 'CustomerApp / CourierApp / FoodGalaxy'],
            ['mot' => 'livraison', 'sens' => ['le trajet du livreur (opérations)', 'les 2,99 € de frais (compta)'], 'termes' => 'Delivery / DeliveryFee'],
        ];
    }

    /**
     * Frise : type = action|regle ; acteur et systeme optionnels.
     *
     * @return array{normal: list<array<string, string>>, expiration: list<array<string, string>>}
     */
    public static function frise(): array
    {
        return [
            'normal' => [
                ['evenement' => 'Plat ajouté au panier', 'type' => 'action', 'declencheur' => 'Ajouter un plat', 'acteur' => 'Client', 'systeme' => 'App mobile client (API)'],
                ['evenement' => 'Code promo appliqué', 'type' => 'action', 'declencheur' => 'Appliquer un code promo', 'acteur' => 'Client', 'systeme' => ''],
                ['evenement' => 'Commande passée', 'type' => 'action', 'declencheur' => 'Passer commande', 'acteur' => 'Client', 'systeme' => ''],
                ['evenement' => 'Paiement encaissé', 'type' => 'regle', 'declencheur' => 'Quand la commande est passée', 'acteur' => '', 'systeme' => 'Prestataire de paiement'],
                ['evenement' => 'Commande transmise au restaurant', 'type' => 'regle', 'declencheur' => 'Quand le paiement est encaissé', 'acteur' => '', 'systeme' => ''],
                ['evenement' => 'Commande acceptée', 'type' => 'action', 'declencheur' => 'Accepter la commande', 'acteur' => 'Restaurant', 'systeme' => ''],
                ['evenement' => 'Livreur attribué', 'type' => 'regle', 'declencheur' => 'Quand la commande est acceptée', 'acteur' => '', 'systeme' => ''],
                ['evenement' => 'Commande prête', 'type' => 'action', 'declencheur' => 'Signaler que la commande est prête', 'acteur' => 'Restaurant', 'systeme' => ''],
                ['evenement' => 'Repas récupéré', 'type' => 'action', 'declencheur' => 'Récupérer le repas', 'acteur' => 'Livreur', 'systeme' => ''],
                ['evenement' => 'Commande livrée', 'type' => 'action', 'declencheur' => 'Déclarer la livraison', 'acteur' => 'Livreur', 'systeme' => 'App livreur'],
                ['evenement' => 'Commission calculée', 'type' => 'regle', 'declencheur' => 'Quand la commande est livrée', 'acteur' => '', 'systeme' => ''],
                ['evenement' => 'Rémunération de course enregistrée', 'type' => 'regle', 'declencheur' => 'Quand la commande est livrée', 'acteur' => '', 'systeme' => ''],
                ['evenement' => 'Versement effectué au restaurant', 'type' => 'regle', 'declencheur' => 'Chaque lundi', 'acteur' => '', 'systeme' => 'Banque'],
            ],
            'expiration' => [
                ['evenement' => 'Commande expirée', 'type' => 'regle', 'declencheur' => 'Quand 3 min passent sans acceptation', 'acteur' => '', 'systeme' => ''],
                ['evenement' => 'Commande annulée', 'type' => 'regle', 'declencheur' => 'Quand la commande expire', 'acteur' => '', 'systeme' => ''],
                ['evenement' => 'Client remboursé', 'type' => 'regle', 'declencheur' => 'Quand la commande est annulée', 'acteur' => '', 'systeme' => 'Prestataire de paiement'],
                ['evenement' => 'Code promo rendu au client', 'type' => 'regle', 'declencheur' => 'Quand la commande est annulée', 'acteur' => '', 'systeme' => ''],
                ['evenement' => "Restaurant prévenu de l'annulation", 'type' => 'regle', 'declencheur' => 'Quand la commande est annulée', 'acteur' => '', 'systeme' => ''],
                ['evenement' => "Livreur prévenu de l'annulation", 'type' => 'regle', 'declencheur' => 'Quand la commande est annulée', 'acteur' => '', 'systeme' => ''],
            ],
        ];
    }

    /** @return list<array{evenement: string, message: ?array{0: string, 1: string}, points: list<string>, impossible: bool}> */
    public static function samediSoir(): array
    {
        return [
            ['evenement' => 'Commande passée', 'message' => null, 'points' => [], 'impossible' => false],
            ['evenement' => 'Livreur attribué', 'message' => ['M4', "Client : « votre livreur arrive » sur une commande jamais acceptée, le livreur n'est jamais venu."], 'points' => ['Livreur attribué avant Commande acceptée', 'Le client voit un message de livraison sans acceptation'], 'impossible' => false],
            ['evenement' => 'Commande expirée', 'message' => ['M2', "Sakura : 40 commandes préparées, affichées annulées, personne ne m'a prévenu, serai-je payé ?"], 'points' => ['Restaurant pas prévenu que le délai court', 'Le restaurant cuisine sans avoir accepté', "Client pas prévenu de l'expiration"], 'impossible' => false],
            ['evenement' => 'Commande annulée', 'message' => null, 'points' => ["Livreur pas prévenu de l'annulation", 'Code promo pas rendu au client'], 'impossible' => false],
            ['evenement' => 'Client remboursé', 'message' => null, 'points' => [], 'impossible' => false],
            ['evenement' => 'Repas récupéré', 'message' => ['M3', 'Livreur : 6 livraisons « livrées » dans mon app, « annulées » pour FoodGalaxy, mes courses comptent ?'], 'points' => ['Repas récupéré après Commande annulée', 'Deux statuts : app livreur et FoodGalaxy'], 'impossible' => true],
            ['evenement' => 'Commande livrée', 'message' => ['M1', 'Client : sushis reçus et remboursé, mon code PIZZA5 ne marche plus.'], 'points' => ['Commande livrée après Commande annulée', 'Versement et course : comptés ou non ?'], 'impossible' => true],
        ];
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: string}> */
    public static function regles(): array
    {
        return [
            ['R1', "Si la commande n'est pas acceptée, aucun livreur ne lui est attribué.", 'Mois 5 + M4', 'US4'],
            ['R2', "Si la commande n'est pas acceptée, le client ne voit aucun message de livraison.", 'M4', 'US7'],
            ['R3', 'Si la commande est annulée, elle ne peut plus être livrée.', 'M1, M3', 'US5'],
            ['R4', 'Si la commande est annulée, le livreur attribué est prévenu et sa course arrêtée.', 'M3', 'US5'],
            ['R5', 'Si la commande est annulée, le restaurant est prévenu dans son espace.', 'M2', 'US3'],
            ['R6', 'Si la commande est annulée, le client est prévenu.', 'M4', 'US8'],
            ['R7', 'Si la commande est annulée, le code promo est rendu au client.', 'Mois 2 + M1', 'US9'],
            ['R8', 'Si 2 minutes passent sans acceptation, le restaurant reçoit une alerte.', 'Mois 4 + M2', 'US1, US2'],
            ['R9', 'Si le repas a été récupéré, la commande ne peut plus être annulée automatiquement.', 'Samedi', 'US6'],
            ['R10', "Si le livreur déclare une livraison, elle n'est enregistrée que si le repas a été récupéré.", 'Mois 5 + M3', 'US6'],
            ['R11', 'Si la commande est livrée, plats − commission entrent dans le versement du lundi.', 'Note compta', 'US11'],
            ['R12', "Si la commande est annulée, elle n'entre pas dans le versement.", 'Note compta', 'US11'],
            ['R13', "Si le restaurant n'a pas accepté en 3 minutes, la commande expire.", 'Mois 4', 'US1'],
            ['R14', 'Si la commande expire, le client est remboursé du montant payé.', 'Mois 4', 'US8'],
            ['R15', 'Si un code promo est appliqué, la réduction porte sur les plats, jamais sur la livraison.', 'Mois 2', 'US10'],
            ['R16', 'Si la commande est livrée, la commission est calculée avec le taux du contrat du restaurant.', 'Note compta', 'US12'],
        ];
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: string}> */
    public static function userStories(): array
    {
        return [
            ['US1', 'Restaurant', "accepter une commande dans mon espace avant de la cuisiner, pour qu'elle me soit payée.", 'R13, R8'],
            ['US2', 'Restaurant', 'être alerté quand il reste 1 minute pour accepter.', 'R8'],
            ['US3', 'Restaurant', 'être prévenu quand une commande est annulée, pour ne pas la préparer.', 'R5'],
            ['US4', 'Livreur', 'recevoir une course seulement pour une commande acceptée.', 'R1'],
            ['US5', 'Livreur', 'être prévenu tout de suite si la commande de ma course est annulée.', 'R4, R3'],
            ['US6', 'Livreur', 'déclarer la livraison seulement après avoir récupéré le repas, pour que ma course compte.', 'R10, R9'],
            ['US7', 'Client', 'voir « votre livreur arrive » seulement si le restaurant a accepté ma commande.', 'R2'],
            ['US8', 'Client', 'être prévenu et remboursé si ma commande est annulée.', 'R6, R14'],
            ['US9', 'Client', 'récupérer mon code promo si ma commande est annulée.', 'R7'],
            ['US10', 'Client', "que mon code promo réduise les plats mais pas la livraison, sur le site comme sur l'app.", 'R15'],
            ['US11', 'Comptable', 'ne verser que les commandes livrées le lundi.', 'R11, R12'],
            ['US12', 'Comptable', 'calculer la commission avec le taux du contrat de chaque restaurant.', 'R16'],
        ];
    }

    /** @return list<array{0: string, 1: string, 2: string, 3: string}> */
    public static function quiDecide(): array
    {
        return [
            ['Annulée', 'Expiration à 3 min, refus du restaurant, client avant acceptation', "La Commande (Prise de commande), seulement tant que le repas n'est pas récupéré", 'Responsable des opérations'],
            ['Livrée', 'Le livreur, depuis son application', "La Commande, si le repas a été récupéré. L'app livreur propose, la Commande décide.", 'Responsable des opérations'],
            ['Payée par le client', 'Le prestataire de paiement', 'Le contexte Paiement', 'Responsable financier'],
            ['Versée au restaurant', 'Chaque lundi, automatiquement', 'La Comptabilité, à partir du seul fait « Commande livrée »', 'Comptable'],
        ];
    }

    /** @return list<array{0: string, 1: string, 2: string}> */
    public static function pointsFlous(): array
    {
        return [
            ['Faut-il reverser au restaurant les 212 commandes du samedi ?', 'Oui : on les régularise en « livrées » et on les verse. FoodGalaxy absorbe les remboursements.', "Le restaurant a préparé, le livreur a livré : l'erreur vient du système."],
            ['Les courses du samedi sont-elles rémunérées ?', 'Oui, toute course où le repas a été récupéré.', "Le livreur a travaillé et n'avait pas été prévenu."],
            ['Où est le taux de commission « selon contrat » ?', 'Un taux par restaurant, 15 % par défaut.', 'La note compta parle du contrat du restaurant.'],
            ['Un code promo est-il à usage unique ?', 'Oui, un usage par client.', 'Son code PIZZA5 ne fonctionne plus : il était consommé.'],
            ['Réduction plus grande que les plats ?', 'Plafonnée au montant des plats, la livraison reste due.', 'Mois 2 : la réduction ne touche jamais la livraison.'],
            ['Le restaurant peut-il refuser ?', 'Oui, refus explicite = annulation immédiate.', "Plus rapide qu'attendre 3 minutes, même effet."],
        ];
    }

    /** @return list<array{nom: string, responsable: string, evenements: list<string>}> */
    public static function contextes(): array
    {
        return [
            ['nom' => 'Prise de commande', 'responsable' => 'Responsable produit', 'evenements' => ['Plat ajouté au panier', 'Commande passée', 'Commande annulée', 'Commande livrée']],
            ['nom' => 'Promotions', 'responsable' => 'Responsable marketing', 'evenements' => ['Code promo appliqué', 'Code promo rendu au client']],
            ['nom' => 'Restaurant', 'responsable' => 'Responsable partenariats restaurants', 'evenements' => ['Commande transmise', 'Commande acceptée', 'Commande expirée', 'Commande prête']],
            ['nom' => 'Livraison', 'responsable' => 'Responsable des opérations', 'evenements' => ['Livreur attribué', 'Repas récupéré', 'Livraison déclarée', 'Livreur prévenu']],
            ['nom' => 'Paiement', 'responsable' => 'Responsable financier', 'evenements' => ['Paiement encaissé', 'Client remboursé']],
            ['nom' => 'Comptabilité', 'responsable' => 'Comptable', 'evenements' => ['Commission calculée', 'Rémunération de course', 'Versement effectué']],
        ];
    }

    /** @return list<array{0: string, 1: string, 2: string}> */
    public static function fleches(): array
    {
        return [
            ['Prise de commande', 'Paiement', 'Commande passée, Commande annulée'],
            ['Paiement', 'Prise de commande', 'Paiement encaissé'],
            ['Prise de commande', 'Restaurant', 'Commande transmise, Commande annulée'],
            ['Restaurant', 'Prise de commande', 'Commande acceptée, Commande expirée'],
            ['Prise de commande', 'Livraison', 'Commande acceptée, Commande annulée'],
            ['Livraison', 'Prise de commande', 'Repas récupéré, Livraison déclarée'],
            ['Promotions', 'Prise de commande', 'Code promo appliqué'],
            ['Prise de commande', 'Promotions', 'Commande annulée (code à rendre)'],
            ['Prise de commande', 'Comptabilité', 'Commande livrée'],
            ['Livraison', 'Comptabilité', 'Course effectuée'],
            ['Paiement', 'Comptabilité', 'Client remboursé'],
        ];
    }
}
