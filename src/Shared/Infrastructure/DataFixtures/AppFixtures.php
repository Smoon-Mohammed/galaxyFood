<?php

namespace App\Shared\Infrastructure\DataFixtures;

use App\Catalog\Domain\MenuSection;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use App\Ordering\Domain\Order;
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
        $manager->persist($this->withPassword(User::operations('operations@foodgalaxy.test', 'Camille', 'Opérations')));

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
            ['Green Croix-Rousse', '20 boulevard de la Croix-Rousse, 69004 Lyon', 'Végétarien', 1200, false, null, []],
        ];

        $firstOpen = null;
        foreach ($restaurants as [$name, $address, $cuisine, $minimum, $open, $owner, $products]) {
            $restaurant = new Restaurant($name, $address, $cuisine, $minimum);
            if ($open) {
                $restaurant->open();
            }
            if ($owner) {
                $restaurateur = $this->withPassword(User::restaurateur(...$owner));
                $restaurant->assignOwner($restaurateur);
                $manager->persist($restaurateur);
            }
            $manager->persist($restaurant);
            foreach ($products as [$section, $productName, $description, $price]) {
                $manager->persist(new Product($restaurant, $productName, $price, $section, $description));
            }
            $firstOpen ??= $restaurant;
        }

        $lea = $this->withPassword(User::customer('lea@foodgalaxy.test', 'Léa', 'Martin'));
        $manager->persist($lea);

        $products = $firstOpen->getProducts()->toArray();
        $manager->persist(Order::place($lea, $firstOpen, [[$products[1], 2], [$products[3], 1]], new \DateTimeImmutable('-2 days 19:30')));

        $manager->flush();
    }

    private function withPassword(User $user): User
    {
        $user->changePassword($this->hasher->hashPassword($user, self::DEMO_PASSWORD));

        return $user;
    }
}
