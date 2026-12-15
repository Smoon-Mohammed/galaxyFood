<?php

namespace App\Controller;

use App\Entity\Restaurant;
use App\Ordering\CartStorage;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class RestaurantController extends AbstractController
{
    #[Route('/restaurants/{id}', name: 'app_restaurant', requirements: ['id' => '\d+'])]
    public function show(Restaurant $restaurant, CartStorage $cartStorage): Response
    {
        if (!$restaurant->isOpen()) {
            $this->addFlash('warning', sprintf('%s est fermé pour le moment.', $restaurant->getName()));

            return $this->redirectToRoute('app_home');
        }

        $cart = $cartStorage->get();

        return $this->render('restaurant/show.html.twig', [
            'restaurant' => $restaurant,
            'menu' => $restaurant->getAvailableMenu(),
            'cart' => $cart,
            'cartIsElsewhere' => null !== $cart->getRestaurantId() && $cart->getRestaurantId() !== $restaurant->getId(),
        ]);
    }
}
