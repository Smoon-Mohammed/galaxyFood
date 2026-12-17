<?php

namespace App\Ordering\Infrastructure\Controller;

use App\Identity\Domain\User;
use App\Ordering\Application\CancelOrder;
use App\Ordering\Domain\CancellationReason;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderActionRefused;
use App\Ordering\Domain\OrderRepository;
use App\Shared\Domain\Money;
use App\Shared\Infrastructure\Routing\EntityId;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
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

        return $this->render('order/show.html.twig', [
            'order' => $order,
            'back' => $this->generateUrl('customer_orders'),
            'cancellationReasons' => CancellationReason::cases(),
        ]);
    }

    #[Route('/{id}/annuler', name: 'customer_order_cancel', methods: ['POST'], requirements: ['id' => EntityId::PATTERN])]
    public function cancel(Order $order, Request $request, CancelOrder $cancelOrder, #[CurrentUser] User $customer): Response
    {
        if (!$this->isCsrfTokenValid('order', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }
        if (!$order->belongsTo($customer)) {
            throw $this->createNotFoundException();
        }

        $reason = CancellationReason::tryFrom($request->request->getString('reason'));
        if (null === $reason) {
            $this->addFlash('danger', 'Choisissez un motif pour annuler votre commande.');
        } else {
            try {
                $cancelOrder((int) $order->getId(), $reason, Money::fromCents(max(0, $request->request->getInt('refund'))));
                $this->addFlash('success', 'Votre commande est annulée.');
            } catch (OrderActionRefused $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->redirectToRoute('customer_order', ['id' => $order->getId()]);
    }
}
