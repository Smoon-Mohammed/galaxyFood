<?php

namespace App\Ordering\Infrastructure\Controller;

use App\Catalog\Infrastructure\Security\CurrentRestaurant;
use App\Ordering\Application\AcceptOrder;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderActionRefused;
use App\Ordering\Domain\OrderRepository;
use App\Shared\Infrastructure\Routing\EntityId;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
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

    /** Il n'y a pas d'action « refuser » : le restaurant ne répond pas, et la commande expire (R16c). */
    #[Route('/{id}/accepter', name: 'restaurateur_order_accept', methods: ['POST'], requirements: ['id' => EntityId::PATTERN])]
    public function accept(Order $order, Request $request, AcceptOrder $acceptOrder): Response
    {
        if (!$this->isCsrfTokenValid('restaurateur', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }
        $this->currentRestaurant->denyUnlessMine($order->getRestaurant());

        try {
            $acceptOrder((int) $order->getId());
            $this->addFlash('success', sprintf('Commande #%d acceptée : vous pouvez la préparer.', $order->getId()));
        } catch (OrderActionRefused $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('restaurateur_dashboard');
    }
}
