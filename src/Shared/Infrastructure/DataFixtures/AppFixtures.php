<?php

namespace App\Shared\Infrastructure\DataFixtures;

use App\Catalog\Domain\MenuSection;
use App\Catalog\Domain\Dish;
use App\Catalog\Domain\Restaurant;
use App\Delivery\Domain\Courier;
use App\Delivery\Domain\Delivery;
use App\Identity\Domain\Email;
use App\Identity\Domain\User;
use App\Ordering\Domain\Order;
use App\Promotion\Domain\PromoCode;
use App\Promotion\Domain\Promotion;
use App\Shared\Domain\Money;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Données de démonstration (développement uniquement).
 * Tous les comptes ont le mot de passe « foodgalaxy ».
 */
final class AppFixtures extends Fixture
{
    public const DEMO_PASSWORD = 'foodgalaxy';

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $manager->persist($this->withPassword(User::operations(Email::fromString('operations@foodgalaxy.test'), 'Camille', 'Opérations')));

        $restaurants = [
            ['Pizzeria Bellecour', '12 place Bellecour, 69002 Lyon', 'Pizzeria', 1500, true, ['marco@foodgalaxy.test', 'Marco', 'Rossi'], [
                [MenuSection::Starter, 'Bruschetta', 'Pain grillé, tomates, basilic', 650],
                [MenuSection::Main, 'Margherita', 'Tomate, mozzarella, basilic', 1050],
                [MenuSection::Main, 'Quattro formaggi', 'Quatre fromages italiens', 1350],
                [MenuSection::Dessert, 'Tiramisu', 'Recette de la nonna', 590],
                [MenuSection::Drink, 'Limonade artisanale', '33 cl', 350],
            ]],
            ['Sushi Saxe', '48 avenue de Saxe, 69006 Lyon', 'Japonais', 1000, true, ['yuki@foodgalaxy.test', 'Yuki', 'Tanaka'], [
                [MenuSection::Starter, 'Soupe miso', 'Tofu, wakamé', 400],
                [MenuSection::Main, 'Plateau saumon', '12 pièces', 1490],
                [MenuSection::Main, 'Chirashi', 'Riz vinaigré, poissons crus', 1590],
                [MenuSection::Dessert, 'Mochi', 'Deux pièces, thé matcha', 450],
                [MenuSection::Drink, 'Thé vert glacé', '50 cl', 300],
            ]],
            ['Le Bouchon des Terreaux', '3 rue Sainte-Catherine, 69001 Lyon', 'Bouchon lyonnais', 2000, true, ['paul@foodgalaxy.test', 'Paul', 'Bocuse-Martin'], [
                [MenuSection::Starter, 'Salade lyonnaise', 'Lardons, croûtons, œuf poché', 890],
                [MenuSection::Main, 'Quenelle de brochet', 'Sauce Nantua', 1690],
                [MenuSection::Main, 'Andouillette', 'Sauce moutarde, gratin', 1590],
                [MenuSection::Dessert, 'Tarte aux pralines', 'Pralines roses', 650],
                [MenuSection::Drink, 'Eau pétillante', '50 cl', 300],
            ]],
            ['Smash Guillotière', '27 grande rue de la Guillotière, 69007 Lyon', 'Burgers', 1200, true, ['sofia@foodgalaxy.test', 'Sofia', 'Almeida'], [
                [MenuSection::Starter, 'Frites maison', 'Pommes de terre du Forez, sel fumé', 390],
                [MenuSection::Starter, 'Onion rings', 'Six pièces, sauce barbecue', 490],
                [MenuSection::Main, 'Smash classique', 'Double bœuf, cheddar, pickles', 1150],
                [MenuSection::Main, 'Smash poulet croustillant', 'Poulet pané, coleslaw', 1190],
                [MenuSection::Main, 'Smash végé', 'Galette de pois chiches, avocat', 1090],
                [MenuSection::Dessert, 'Cookie noisette', 'Servi tiède', 350],
                [MenuSection::Drink, 'Cola artisanal', '33 cl', 320],
            ]],
            ['Le Cèdre de Jean-Macé', '6 place Jean-Macé, 69007 Lyon', 'Libanais', 1500, true, ['karim@foodgalaxy.test', 'Karim', 'Haddad'], [
                [MenuSection::Starter, 'Houmous', 'Pois chiches, tahini, citron', 550],
                [MenuSection::Starter, 'Falafels', 'Cinq pièces, sauce tarator', 620],
                [MenuSection::Main, 'Assiette chawarma', 'Poulet mariné, riz, crudités', 1390],
                [MenuSection::Main, 'Mezzé à partager', 'Huit spécialités froides et chaudes', 2450],
                [MenuSection::Dessert, 'Baklawa', 'Trois pièces, pistache', 520],
                [MenuSection::Drink, 'Citronnade à la menthe', '40 cl', 380],
            ]],
            ['Comptoir du Kerala', '14 rue de Marseille, 69007 Lyon', 'Indien', 1500, true, ['priya@foodgalaxy.test', 'Priya', 'Nair'], [
                [MenuSection::Starter, 'Samosas aux légumes', 'Deux pièces, chutney tamarin', 490],
                [MenuSection::Starter, 'Naan au fromage', 'Cuit au four tandoor', 350],
                [MenuSection::Main, 'Poulet tikka masala', 'Sauce tomate épicée, riz basmati', 1450],
                [MenuSection::Main, 'Dal makhani', 'Lentilles noires mijotées, riz', 1190],
                [MenuSection::Dessert, 'Kulfi mangue', 'Glace indienne', 480],
                [MenuSection::Drink, 'Lassi à la rose', '30 cl', 390],
            ]],
            ['Taqueria Mercière', '31 rue Mercière, 69002 Lyon', 'Mexicain', 1200, true, ['diego@foodgalaxy.test', 'Diego', 'Ramirez'], [
                [MenuSection::Starter, 'Guacamole et totopos', 'Avocat, citron vert, coriandre', 650],
                [MenuSection::Main, 'Tacos al pastor', 'Trois pièces, porc mariné, ananas', 1190],
                [MenuSection::Main, 'Burrito bœuf', 'Haricots noirs, riz, cheddar', 1250],
                [MenuSection::Main, 'Quesadilla champignons', 'Fromage fondu, maïs', 1050],
                [MenuSection::Dessert, 'Churros', 'Sauce chocolat', 550],
                [MenuSection::Drink, 'Agua fresca hibiscus', '40 cl', 350],
            ]],
            ['Baan Siam', '9 cours Gambetta, 69003 Lyon', 'Thaïlandais', 1500, true, ['malee@foodgalaxy.test', 'Malee', 'Srisai'], [
                [MenuSection::Starter, 'Salade de papaye verte', 'Cacahuètes, citron vert, piment', 720],
                [MenuSection::Starter, 'Brochettes satay', 'Quatre pièces, sauce cacahuète', 690],
                [MenuSection::Main, 'Pad thaï crevettes', 'Nouilles de riz sautées', 1390],
                [MenuSection::Main, 'Curry vert au poulet', 'Lait de coco, basilic thaï, riz', 1350],
                [MenuSection::Dessert, 'Riz gluant à la mangue', 'Lait de coco', 590],
                [MenuSection::Drink, 'Thé glacé thaï', '40 cl', 400],
            ]],
            ['Phở Garibaldi', '112 rue Garibaldi, 69006 Lyon', 'Vietnamien', 1200, true, ['linh@foodgalaxy.test', 'Linh', 'Nguyen'], [
                [MenuSection::Starter, 'Rouleaux de printemps', 'Deux pièces, crevettes et menthe', 560],
                [MenuSection::Starter, 'Nems au porc', 'Quatre pièces, salade', 620],
                [MenuSection::Main, 'Phở bò', 'Bouillon de bœuf, nouilles de riz', 1290],
                [MenuSection::Main, 'Bò bún', 'Bœuf sauté, vermicelles, nems', 1320],
                [MenuSection::Dessert, 'Perles de coco', 'Deux pièces', 420],
                [MenuSection::Drink, 'Café glacé vietnamien', 'Lait concentré', 390],
            ]],
            ['La Vapeur de Jade', '5 rue d\'Aguesseau, 69007 Lyon', 'Chinois', 1000, true, ['mei@foodgalaxy.test', 'Mei', 'Chen'], [
                [MenuSection::Starter, 'Raviolis au porc', 'Six pièces, vapeur', 620],
                [MenuSection::Starter, 'Soupe pékinoise', 'Aigre et piquante', 480],
                [MenuSection::Main, 'Nouilles sautées au bœuf', 'Légumes croquants, soja', 1150],
                [MenuSection::Main, 'Aubergines à la sichuanaise', 'Ail, piment, riz', 1090],
                [MenuSection::Dessert, 'Nougat chinois', 'Sésame', 320],
                [MenuSection::Drink, 'Thé au jasmin', '50 cl', 280],
            ]],
            ['Dar Monplaisir', '18 avenue des Frères-Lumière, 69008 Lyon', 'Marocain', 1800, true, ['yasmine@foodgalaxy.test', 'Yasmine', 'Benali'], [
                [MenuSection::Starter, 'Zaalouk', 'Caviar d\'aubergines, pain maison', 580],
                [MenuSection::Starter, 'Briouates au fromage', 'Trois pièces', 620],
                [MenuSection::Main, 'Tajine poulet citron', 'Olives, citron confit, semoule', 1590],
                [MenuSection::Main, 'Couscous sept légumes', 'Bouillon parfumé, pois chiches', 1450],
                [MenuSection::Dessert, 'Cornes de gazelle', 'Trois pièces, amande', 550],
                [MenuSection::Drink, 'Thé à la menthe', '40 cl', 350],
            ]],
            ['Pasta Vaise', '40 rue de Bourgogne, 69009 Lyon', 'Italien', 1200, true, ['giulia@foodgalaxy.test', 'Giulia', 'Ferrari'], [
                [MenuSection::Starter, 'Burrata', 'Tomates anciennes, pesto', 890],
                [MenuSection::Main, 'Carbonara', 'Guanciale, pecorino, jaune d\'œuf', 1290],
                [MenuSection::Main, 'Lasagnes maison', 'Bœuf mijoté, béchamel', 1350],
                [MenuSection::Main, 'Gnocchis au gorgonzola', 'Noix, sauge', 1250],
                [MenuSection::Dessert, 'Panna cotta', 'Coulis de framboise', 520],
                [MenuSection::Drink, 'Chinotto', '33 cl', 340],
            ]],
            ['Poke Confluence', '86 quai Perrache, 69002 Lyon', 'Poke bowls', 1200, true, ['noa@foodgalaxy.test', 'Noa', 'Kealoha'], [
                [MenuSection::Starter, 'Edamame', 'Fleur de sel', 420],
                [MenuSection::Main, 'Poke saumon', 'Avocat, mangue, riz vinaigré', 1350],
                [MenuSection::Main, 'Poke thon mariné', 'Concombre, algues, sésame', 1390],
                [MenuSection::Main, 'Poke tofu', 'Edamame, carotte, sauce cacahuète', 1190],
                [MenuSection::Dessert, 'Salade de fruits frais', 'Menthe, citron vert', 490],
                [MenuSection::Drink, 'Eau de coco', '33 cl', 360],
            ]],
            ['Crêperie Saint-Jean', '22 rue du Bœuf, 69005 Lyon', 'Crêperie', 1000, false, ['erwan@foodgalaxy.test', 'Erwan', 'Le Goff'], [
                [MenuSection::Main, 'Galette complète', 'Jambon, œuf, emmental', 950],
                [MenuSection::Main, 'Galette chèvre miel', 'Chèvre fermier, noix', 1050],
                [MenuSection::Dessert, 'Crêpe caramel beurre salé', 'Caramel maison', 580],
                [MenuSection::Dessert, 'Crêpe chocolat', 'Chocolat noir, amandes', 560],
                [MenuSection::Drink, 'Cidre brut', '33 cl', 420],
            ]],
            // Juste signé : pas encore de compte restaurateur ni de carte (à faire depuis l'espace opérations).
            ['Green Croix-Rousse', '20 boulevard de la Croix-Rousse, 69004 Lyon', 'Végétarien', 1200, false, null, []],
        ];

        $firstOpen = null;
        foreach ($restaurants as [$name, $address, $cuisine, $minimum, $open, $owner, $dishes]) {
            $restaurant = new Restaurant($name, $address, $cuisine, Money::fromCents($minimum));
            if ($open) {
                $restaurant->open();
            }
            if ($owner) {
                $restaurateur = $this->withPassword(User::restaurateur(Email::fromString($owner[0]), $owner[1], $owner[2]));
                $restaurant->assignOwner($restaurateur);
                $manager->persist($restaurateur);
            }
            $manager->persist($restaurant);
            foreach ($dishes as [$section, $dishName, $description, $price]) {
                $manager->persist(new Dish($restaurant, $dishName, Money::fromCents($price), $section, $description));
            }
            $firstOpen ??= $restaurant;
        }

        $lea = $this->withPassword(User::customer(Email::fromString('lea@foodgalaxy.test'), 'Léa', 'Martin'));
        $manager->persist($lea);

        $dishes = $firstOpen->getDishes()->toArray();
        $placedAt = new \DateTimeImmutable('-2 days 19:30');
        $order = Order::place($lea, $firstOpen, [[$dishes[1], 2], [$dishes[3], 1]], placedAt: $placedAt);
        $order->accept($placedAt->modify('+1 minute'));
        $order->pickUp($placedAt->modify('+20 minutes'));
        $order->deliver($placedAt->modify('+35 minutes'));
        $manager->persist($order);

        $samir = new Courier($this->withPassword(User::courier(Email::fromString('samir@foodgalaxy.test'), 'Samir', 'Diallo')));
        $samir->goOnDuty($placedAt);
        $manager->persist($samir);
        $manager->persist(new Courier($this->withPassword(User::courier(Email::fromString('ines@foodgalaxy.test'), 'Inès', 'Moreau'))));

        $manager->persist(new Promotion(PromoCode::fromString('PIZZA5'), Money::fromCents(500)));

        $manager->flush();

        // La course ne connaît que le numéro de la commande : il faut l'avoir enregistrée avant.
        $delivery = Delivery::request((int) $order->getId(), $placedAt->modify('+1 minute'));
        $delivery->assignTo($samir, $placedAt->modify('+1 minute'));
        $delivery->pickUpMeal($samir);
        $delivery->complete($samir, $placedAt->modify('+35 minutes'));
        $manager->persist($delivery);
        $manager->flush();
    }

    private function withPassword(User $user): User
    {
        $user->changePassword($this->hasher->hashPassword($user, self::DEMO_PASSWORD));

        return $user;
    }
}
