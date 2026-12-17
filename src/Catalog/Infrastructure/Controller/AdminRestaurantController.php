<?php

namespace App\Catalog\Infrastructure\Controller;

use App\Catalog\Application\CreateRestaurant;
use App\Catalog\Application\CreateRestaurateurAccount;
use App\Catalog\Application\RestaurantData;
use App\Catalog\Domain\Restaurant;
use App\Catalog\Domain\RestaurantRepository;
use App\Catalog\Infrastructure\Form\RestaurantType;
use App\Identity\Application\AccountData;
use App\Identity\Infrastructure\Form\AccountType;
use App\Shared\Infrastructure\Routing\EntityId;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Espace du responsable des opérations, partie restaurants (annexe E) :
 * il crée les restaurants et les comptes restaurateurs, mais ne modifie pas les cartes.
 * Les commandes sont dans le contexte Ordering (AdminOrderController).
 */
#[Route('/admin')]
final class AdminRestaurantController extends AbstractController
{
    #[Route('', name: 'admin_restaurants', methods: ['GET'])]
    public function restaurants(RestaurantRepository $restaurants): Response
    {
        return $this->render('admin/restaurants.html.twig', ['restaurants' => $restaurants->all()]);
    }

    #[Route('/restaurants/nouveau', name: 'admin_restaurant_new', methods: ['GET', 'POST'])]
    public function newRestaurant(Request $request, CreateRestaurant $createRestaurant): Response
    {
        $data = new RestaurantData();
        $form = $this->createForm(RestaurantType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $restaurant = $createRestaurant($data);
            $this->addFlash('success', sprintf('%s est créé (fermé). Créez maintenant le compte du restaurateur.', $restaurant->getName()));

            return $this->redirectToRoute('admin_restaurant', ['id' => $restaurant->getId()]);
        }

        return $this->render('admin/restaurant_new.html.twig', ['form' => $form]);
    }

    /** Fiche en lecture seule, avec la création du compte restaurateur si besoin. */
    #[Route('/restaurants/{id}', name: 'admin_restaurant', methods: ['GET', 'POST'], requirements: ['id' => EntityId::PATTERN])]
    public function restaurant(Restaurant $restaurant, Request $request, CreateRestaurateurAccount $createAccount): Response
    {
        $form = null;
        if (null === $restaurant->getOwner()) {
            $data = new AccountData();
            $form = $this->createForm(AccountType::class, $data);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                try {
                    $restaurateur = $createAccount($restaurant, $data);
                    $this->addFlash('success', sprintf('Compte créé pour %s. Envoyez-lui ses accès (%s).', $restaurateur->getFullName(), $restaurateur->getEmail()));

                    return $this->redirectToRoute('admin_restaurant', ['id' => $restaurant->getId()]);
                } catch (\DomainException $e) {
                    $form->get('email')->addError(new FormError($e->getMessage()));
                }
            }
        }

        return $this->render('admin/restaurant_show.html.twig', ['restaurant' => $restaurant, 'form' => $form]);
    }
}
