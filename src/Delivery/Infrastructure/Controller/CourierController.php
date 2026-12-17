<?php

namespace App\Delivery\Infrastructure\Controller;

use App\Delivery\Application\AssignWaitingDeliveries;
use App\Delivery\Application\CompleteDelivery;
use App\Delivery\Application\PickUpMeal;
use App\Delivery\Application\ToggleDuty;
use App\Delivery\Domain\Courier;
use App\Delivery\Domain\CourierRepository;
use App\Delivery\Domain\Delivery;
use App\Delivery\Domain\DeliveryRefused;
use App\Delivery\Domain\DeliveryRepository;
use App\Identity\Domain\User;
use App\Ordering\Domain\OrderActionRefused;
use App\Ordering\Domain\OrderRepository;
use App\Shared\Infrastructure\Routing\EntityId;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** L'application du livreur : sa course en cours, et les deux choses qu'il déclare. */
#[Route('/espace-livreur')]
final class CourierController extends AbstractController
{
    public function __construct(private readonly CourierRepository $couriers)
    {
    }

    #[Route('', name: 'courier_dashboard', methods: ['GET'])]
    public function dashboard(DeliveryRepository $deliveries, OrderRepository $orders, AssignWaitingDeliveries $assignWaitingDeliveries, ClockInterface $clock): Response
    {
        $courier = $this->currentCourier();
        // Un livreur vient peut-être de se libérer : les courses en attente sont attribuées avant l'affichage.
        $assignWaitingDeliveries();

        $since = $clock->now()->modify('-30 minutes');
        $mine = $deliveries->ofCourier($courier);
        $latest = $mine[0] ?? null;
        $current = $latest?->isInProgress() ? $latest : null;

        return $this->render('courier/dashboard.html.twig', [
            'courier' => $courier,
            'current' => $current,
            'order' => $current ? $orders->ofId($current->getOrderId()) : null,
            // Même si une autre course lui est déjà attribuée, le livreur est prévenu pendant 30 minutes (E4).
            'stopped' => array_filter($mine, fn (Delivery $d) => $d->isStopped() && $d->getEndedAt() > $since),
            'past' => array_filter($mine, fn (Delivery $d) => !$d->isInProgress()),
        ]);
    }

    #[Route('/service', name: 'courier_toggle_duty', methods: ['POST'])]
    public function toggleDuty(Request $request, ToggleDuty $toggleDuty): Response
    {
        return $this->act($request, fn (Courier $courier) => $toggleDuty($courier));
    }

    #[Route('/courses/{id}/recuperer', name: 'courier_pick_up', methods: ['POST'], requirements: ['id' => EntityId::PATTERN])]
    public function pickUp(Delivery $delivery, Request $request, PickUpMeal $pickUpMeal): Response
    {
        return $this->act($request, function (Courier $courier) use ($delivery, $pickUpMeal): void {
            $this->denyUnlessMine($delivery, $courier);
            $pickUpMeal($delivery, $courier);
        }, 'Repas récupéré. Bonne route !');
    }

    #[Route('/courses/{id}/livrer', name: 'courier_complete', methods: ['POST'], requirements: ['id' => EntityId::PATTERN])]
    public function complete(Delivery $delivery, Request $request, CompleteDelivery $completeDelivery): Response
    {
        return $this->act($request, function (Courier $courier) use ($delivery, $completeDelivery): void {
            $this->denyUnlessMine($delivery, $courier);
            $completeDelivery($delivery, $courier);
        }, 'Livraison enregistrée. Merci !');
    }

    private function act(Request $request, callable $action, ?string $success = null): Response
    {
        if (!$this->isCsrfTokenValid('courier', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }

        try {
            $action($this->currentCourier());
            if (null !== $success) {
                $this->addFlash('success', $success);
            }
        } catch (DeliveryRefused|OrderActionRefused $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('courier_dashboard');
    }

    private function currentCourier(): Courier
    {
        $user = $this->getUser();

        return ($user instanceof User ? $this->couriers->ofAccount($user) : null) ?? throw $this->createAccessDeniedException();
    }

    private function denyUnlessMine(Delivery $delivery, Courier $courier): void
    {
        if ($delivery->getCourier() !== $courier) {
            throw $this->createNotFoundException();
        }
    }
}
