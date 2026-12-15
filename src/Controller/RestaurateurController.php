<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\Product;
use App\Entity\Restaurant;
use App\Entity\User;
use App\Form\ProductType;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Espace du restaurateur : ouverture, carte et commandes de SON restaurant uniquement (annexe B, C 5.2).
 */
#[Route('/espace-restaurant')]
final class RestaurateurController extends AbstractController
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'restaurateur_dashboard', methods: ['GET'])]
    public function dashboard(OrderRepository $orders): Response
    {
        $restaurant = $this->myRestaurant();

        return $this->render('restaurateur/dashboard.html.twig', [
            'restaurant' => $restaurant,
            'latestOrders' => \array_slice($orders->findForRestaurant($restaurant), 0, 5),
        ]);
    }

    /** Il ouvre et ferme son établissement lui-même (annexe B). */
    #[Route('/ouverture', name: 'restaurateur_toggle_open', methods: ['POST'])]
    public function toggleOpen(Request $request): Response
    {
        $this->checkToken($request);
        $restaurant = $this->myRestaurant();
        $restaurant->isOpen() ? $restaurant->close() : $restaurant->open();
        $this->em->flush();

        $this->addFlash('success', $restaurant->isOpen()
            ? 'Votre restaurant est ouvert : les clients peuvent commander.'
            : 'Votre restaurant est fermé : il n\'apparaît plus aux clients.');

        return $this->redirectToRoute('restaurateur_dashboard');
    }

    #[Route('/carte', name: 'restaurateur_menu', methods: ['GET'])]
    public function menu(): Response
    {
        return $this->render('restaurateur/menu.html.twig', ['restaurant' => $this->myRestaurant()]);
    }

    #[Route('/carte/nouveau', name: 'restaurateur_product_new', methods: ['GET', 'POST'])]
    public function newProduct(Request $request): Response
    {
        $product = new Product($this->myRestaurant());
        $product->setPrice(null);

        return $this->productForm($request, $product, 'Produit ajouté à la carte.');
    }

    #[Route('/carte/{id}/modifier', name: 'restaurateur_product_edit', methods: ['GET', 'POST'])]
    public function editProduct(Request $request, Product $product): Response
    {
        $this->denyUnlessMine($product->getRestaurant());

        return $this->productForm($request, $product, 'Produit modifié. Les commandes déjà passées gardent leur prix.');
    }

    /** Rupture : un produit masqué ne peut plus être commandé (annexe B). */
    #[Route('/carte/{id}/disponibilite', name: 'restaurateur_product_toggle', methods: ['POST'])]
    public function toggleProduct(Request $request, Product $product): Response
    {
        $this->checkToken($request);
        $this->denyUnlessMine($product->getRestaurant());
        $product->isAvailable() ? $product->hide() : $product->show();
        $this->em->flush();

        $this->addFlash('success', sprintf($product->isAvailable() ? '« %s » est de nouveau proposé.' : '« %s » est masqué : il ne peut plus être commandé.', $product->getName()));

        return $this->redirectToRoute('restaurateur_menu');
    }

    #[Route('/commandes', name: 'restaurateur_orders', methods: ['GET'])]
    public function orders(OrderRepository $orders): Response
    {
        $restaurant = $this->myRestaurant();

        return $this->render('restaurateur/orders.html.twig', [
            'restaurant' => $restaurant,
            'orders' => $orders->findForRestaurant($restaurant),
        ]);
    }

    #[Route('/commandes/{id}', name: 'restaurateur_order', methods: ['GET'])]
    public function order(Order $order): Response
    {
        $this->denyUnlessMine($order->getRestaurant());

        return $this->render('order/show.html.twig', ['order' => $order, 'back' => $this->generateUrl('restaurateur_orders')]);
    }

    private function productForm(Request $request, Product $product, string $message): Response
    {
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->em->persist($product);
            $this->em->flush();
            $this->addFlash('success', $message);

            return $this->redirectToRoute('restaurateur_menu');
        }

        return $this->render('restaurateur/product_form.html.twig', ['form' => $form, 'product' => $product]);
    }

    private function myRestaurant(): Restaurant
    {
        $user = $this->getUser();
        $restaurant = $user instanceof User ? $user->getRestaurant() : null;
        if (null === $restaurant) {
            throw $this->createAccessDeniedException("Aucun restaurant n'est rattaché à ce compte.");
        }

        return $restaurant;
    }

    /** La pizzeria ne voit pas ce que vend le japonais d'à côté (annexe B). */
    private function denyUnlessMine(Restaurant $restaurant): void
    {
        if ($restaurant !== $this->myRestaurant()) {
            throw $this->createNotFoundException();
        }
    }

    private function checkToken(Request $request): void
    {
        if (!$this->isCsrfTokenValid('restaurateur', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }
    }
}
