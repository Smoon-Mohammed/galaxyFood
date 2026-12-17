<?php

namespace App\Catalog\Infrastructure\Controller;

use App\Catalog\Domain\Restaurant;
use App\Ordering\Application\ViewCart;
use App\Ordering\Domain\CartRepository;
use App\Shared\Infrastructure\Routing\EntityId;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** La carte d'un restaurant, vue par le client. */
final class RestaurantController extends AbstractController
{
    #[Route('/restaurants/{id}', name: 'app_restaurant', methods: ['GET'], requirements: ['id' => EntityId::PATTERN])]
    public function show(Restaurant $restaurant, CartRepository $carts, ViewCart $viewCart): Response
    {
        if (!$restaurant->isOpen()) {
            $this->addFlash('warning', sprintf('%s est fermé pour le moment.', $restaurant->getName()));

            return $this->redirectToRoute('app_home');
        }

        $cart = $carts->get();

        return $this->render('restaurant/show.html.twig', [
            'restaurant' => $restaurant,
            'menu' => $restaurant->getAvailableMenu(),
            'quantities' => $cart->getQuantities(),
            'cart' => $viewCart(),
            'cartIsElsewhere' => null !== $cart->getRestaurantId() && $cart->getRestaurantId() !== $restaurant->getId(),
        ]);
    }
}
