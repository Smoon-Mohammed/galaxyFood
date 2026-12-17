<?php

namespace App\Ordering\Infrastructure\Controller;

use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderRepository;
use App\Shared\Infrastructure\Routing\EntityId;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** Le responsable des opérations voit toutes les commandes, sans pouvoir les modifier (annexe E). */
#[Route('/admin/commandes')]
final class AdminOrderController extends AbstractController
{
    #[Route('', name: 'admin_orders', methods: ['GET'])]
    public function index(OrderRepository $orders): Response
    {
        return $this->render('admin/orders.html.twig', ['orders' => $orders->all()]);
    }

    #[Route('/{id}', name: 'admin_order', methods: ['GET'], requirements: ['id' => EntityId::PATTERN])]
    public function show(Order $order): Response
    {
        return $this->render('order/show.html.twig', ['order' => $order, 'back' => $this->generateUrl('admin_orders')]);
    }
}
