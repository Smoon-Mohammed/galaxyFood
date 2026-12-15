<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\User;
use App\Repository\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Le client retrouve ses commandes, et seulement les siennes (annexe A, retour P9). */
#[Route('/mes-commandes')]
final class CustomerOrderController extends AbstractController
{
    #[Route('', name: 'customer_orders')]
    public function index(OrderRepository $orders, #[CurrentUser] User $customer): Response
    {
        return $this->render('customer/orders.html.twig', ['orders' => $orders->findForCustomer($customer)]);
    }

    #[Route('/{id}', name: 'customer_order', requirements: ['id' => '\d+'])]
    public function show(Order $order, #[CurrentUser] User $customer): Response
    {
        if (!$order->belongsTo($customer)) {
            throw $this->createNotFoundException();
        }

        return $this->render('order/show.html.twig', ['order' => $order, 'back' => $this->generateUrl('customer_orders')]);
    }
}
