<?php

namespace App\Ordering\Infrastructure\Controller;

use App\Identity\Domain\User;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderRepository;
use App\Shared\Infrastructure\Routing\EntityId;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Le client retrouve ses commandes, et seulement les siennes (annexe A, retour P9). */
#[Route('/mes-commandes')]
final class CustomerOrderController extends AbstractController
{
    #[Route('', name: 'customer_orders', methods: ['GET'])]
    public function index(OrderRepository $orders, #[CurrentUser] User $customer): Response
    {
        return $this->render('customer/orders.html.twig', ['orders' => $orders->forCustomer($customer)]);
    }

    #[Route('/{id}', name: 'customer_order', methods: ['GET'], requirements: ['id' => EntityId::PATTERN])]
    public function show(Order $order, #[CurrentUser] User $customer): Response
    {
        if (!$order->belongsTo($customer)) {
            throw $this->createNotFoundException();
        }

        return $this->render('order/show.html.twig', ['order' => $order, 'back' => $this->generateUrl('customer_orders')]);
    }
}
