<?php

namespace App\Catalog\Infrastructure\Controller;

use App\Catalog\Application\AddDish;
use App\Catalog\Application\ChangeDish;
use App\Catalog\Application\DishData;
use App\Catalog\Application\ToggleDishAvailability;
use App\Catalog\Application\ToggleRestaurantOpening;
use App\Catalog\Domain\Dish;
use App\Catalog\Infrastructure\Form\DishType;
use App\Catalog\Infrastructure\Security\CurrentRestaurant;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderRepository;
use App\Shared\Infrastructure\Routing\EntityId;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Espace du restaurateur : ouverture et carte de SON restaurant uniquement (annexe B, C 5.2).
 * Les commandes reçues sont dans le contexte Ordering (RestaurateurOrderController).
 */
#[Route('/espace-restaurant')]
final class RestaurateurController extends AbstractController
{
    public function __construct(private readonly CurrentRestaurant $currentRestaurant)
    {
    }

    #[Route('', name: 'restaurateur_dashboard', methods: ['GET'])]
    public function dashboard(OrderRepository $orders): Response
    {
        $restaurant = $this->currentRestaurant->get();
        $received = $orders->forRestaurant($restaurant);
        $answered = array_filter($received, fn (Order $o) => !$o->isAwaitingAcceptance());

        return $this->render('restaurateur/dashboard.html.twig', [
            'restaurant' => $restaurant,
            // La plus ancienne d'abord : c'est elle qui expire en premier.
            'ordersToAccept' => array_reverse(array_filter($received, fn (Order $o) => $o->isAwaitingAcceptance())),
            'latestOrders' => \array_slice($answered, 0, 5),
        ]);
    }

    #[Route('/ouverture', name: 'restaurateur_toggle_open', methods: ['POST'])]
    public function toggleOpen(Request $request, ToggleRestaurantOpening $toggleOpening): Response
    {
        $this->checkToken($request);
        $restaurant = $this->currentRestaurant->get();
        $toggleOpening($restaurant);

        $this->addFlash('success', $restaurant->isOpen()
            ? 'Votre restaurant est ouvert : les clients peuvent commander.'
            : 'Votre restaurant est fermé : il n\'apparaît plus aux clients.');

        return $this->redirectToRoute('restaurateur_dashboard');
    }

    #[Route('/carte', name: 'restaurateur_menu', methods: ['GET'])]
    public function menu(): Response
    {
        return $this->render('restaurateur/menu.html.twig', ['restaurant' => $this->currentRestaurant->get()]);
    }

    #[Route('/carte/nouveau', name: 'restaurateur_dish_new', methods: ['GET', 'POST'])]
    public function newDish(Request $request, AddDish $addDish): Response
    {
        $data = new DishData();
        $form = $this->createForm(DishType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $addDish($this->currentRestaurant->get(), $data);
            $this->addFlash('success', 'Plat ajouté à la carte.');

            return $this->redirectToRoute('restaurateur_menu');
        }

        return $this->render('restaurateur/dish_form.html.twig', ['form' => $form, 'dish' => null]);
    }

    #[Route('/carte/{id}/modifier', name: 'restaurateur_dish_edit', methods: ['GET', 'POST'], requirements: ['id' => EntityId::PATTERN])]
    public function editDish(Request $request, Dish $dish, ChangeDish $changeDish): Response
    {
        $this->currentRestaurant->denyUnlessMine($dish->getRestaurant());

        $data = DishData::fromDish($dish);
        $form = $this->createForm(DishType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $changeDish($dish, $data);
            $this->addFlash('success', 'Plat modifié. Les commandes déjà passées gardent leur prix.');

            return $this->redirectToRoute('restaurateur_menu');
        }

        return $this->render('restaurateur/dish_form.html.twig', ['form' => $form, 'dish' => $dish]);
    }

    #[Route('/carte/{id}/disponibilite', name: 'restaurateur_dish_toggle', methods: ['POST'], requirements: ['id' => EntityId::PATTERN])]
    public function toggleDish(Request $request, Dish $dish, ToggleDishAvailability $toggleAvailability): Response
    {
        $this->checkToken($request);
        $this->currentRestaurant->denyUnlessMine($dish->getRestaurant());
        $toggleAvailability($dish);

        $this->addFlash('success', sprintf($dish->isAvailable() ? '« %s » est de nouveau proposé.' : '« %s » est masqué : il ne peut plus être commandé.', $dish->getName()));

        return $this->redirectToRoute('restaurateur_menu');
    }

    private function checkToken(Request $request): void
    {
        if (!$this->isCsrfTokenValid('restaurateur', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }
    }
}
