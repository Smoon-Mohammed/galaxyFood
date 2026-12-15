<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\Restaurant;
use App\Entity\User;
use App\Form\RegistrationFormType;
use App\Form\RestaurantType;
use App\Repository\OrderRepository;
use App\Repository\RestaurantRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Espace du responsable des opérations (annexe E) :
 * il crée les restaurants et les comptes restaurateurs, il voit toutes les commandes,
 * mais il ne modifie ni les commandes ni les cartes.
 */
#[Route('/admin')]
final class AdminController extends AbstractController
{
    #[Route('', name: 'admin_restaurants', methods: ['GET'])]
    public function restaurants(RestaurantRepository $restaurants): Response
    {
        return $this->render('admin/restaurants.html.twig', ['restaurants' => $restaurants->findBy([], ['name' => 'ASC'])]);
    }

    #[Route('/restaurants/nouveau', name: 'admin_restaurant_new', methods: ['GET', 'POST'])]
    public function newRestaurant(Request $request, EntityManagerInterface $em): Response
    {
        $restaurant = new Restaurant();
        $form = $this->createForm(RestaurantType::class, $restaurant);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($restaurant);
            $em->flush();
            $this->addFlash('success', sprintf('%s est créé (fermé). Créez maintenant le compte du restaurateur.', $restaurant->getName()));

            return $this->redirectToRoute('admin_restaurant', ['id' => $restaurant->getId()]);
        }

        return $this->render('admin/restaurant_new.html.twig', ['form' => $form]);
    }

    /** Fiche en lecture seule, avec la création du compte restaurateur si besoin. */
    #[Route('/restaurants/{id}', name: 'admin_restaurant', methods: ['GET', 'POST'])]
    public function restaurant(Restaurant $restaurant, Request $request, EntityManagerInterface $em, UserPasswordHasherInterface $hasher): Response
    {
        $form = null;
        if (null === $restaurant->getOwner()) {
            $restaurateur = (new User())->becomeRestaurateur();
            $form = $this->createForm(RegistrationFormType::class, $restaurateur);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                $restaurateur->setPassword($hasher->hashPassword($restaurateur, $form->get('plainPassword')->getData()));
                $restaurant->assignOwner($restaurateur);
                $em->persist($restaurateur);
                $em->flush();
                $this->addFlash('success', sprintf('Compte créé pour %s. Envoyez-lui ses accès (%s).', $restaurateur->getFullName(), $restaurateur->getEmail()));

                return $this->redirectToRoute('admin_restaurant', ['id' => $restaurant->getId()]);
            }
        }

        return $this->render('admin/restaurant_show.html.twig', ['restaurant' => $restaurant, 'form' => $form]);
    }

    #[Route('/commandes', name: 'admin_orders', methods: ['GET'])]
    public function orders(OrderRepository $orders): Response
    {
        return $this->render('admin/orders.html.twig', ['orders' => $orders->findAllLatestFirst()]);
    }

    #[Route('/commandes/{id}', name: 'admin_order', methods: ['GET'])]
    public function order(Order $order): Response
    {
        return $this->render('order/show.html.twig', ['order' => $order, 'back' => $this->generateUrl('admin_orders')]);
    }
}
