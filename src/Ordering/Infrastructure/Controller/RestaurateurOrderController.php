<?php

namespace App\Ordering\Infrastructure\Controller;

use App\Catalog\Infrastructure\Security\CurrentRestaurant;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderRepository;
use App\Shared\Infrastructure\Routing\EntityId;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Les commandes reçues par le restaurant du restaurateur connecté (C 5.2). */
#[Route('/espace-restaurant/commandes')]
final class RestaurateurOrderController extends AbstractController
{
    public function __construct(private readonly CurrentRestaurant $currentRestaurant)
    {
    }

    #[Route('', name: 'restaurateur_orders', methods: ['GET'])]
    public function index(OrderRepository $orders): Response
    {
        $restaurant = $this->currentRestaurant->get();

        return $this->render('restaurateur/orders.html.twig', [
            'restaurant' => $restaurant,
            'orders' => $orders->forRestaurant($restaurant),
        ]);
    }

    #[Route('/{id}', name: 'restaurateur_order', methods: ['GET'], requirements: ['id' => EntityId::PATTERN])]
    public function show(Order $order): Response
    {
        $this->currentRestaurant->denyUnlessMine($order->getRestaurant());

        return $this->render('order/show.html.twig', ['order' => $order, 'back' => $this->generateUrl('restaurateur_orders'), 'forRestaurant' => true]);
    }
}
