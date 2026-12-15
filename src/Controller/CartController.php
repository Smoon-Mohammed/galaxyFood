<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\User;
use App\Ordering\CartBelongsToAnotherRestaurant;
use App\Ordering\CartStorage;
use App\Ordering\OrderRefused;
use App\Ordering\PlaceOrder;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

#[Route('/panier')]
final class CartController extends AbstractController
{
    public function __construct(private readonly CartStorage $cartStorage)
    {
    }

    #[Route('', name: 'app_cart', methods: ['GET'])]
    public function show(): Response
    {
        $cart = $this->cartStorage->get();
        $restaurant = $this->cartStorage->getRestaurant($cart);
        $items = $this->cartStorage->getItems($cart);
        $total = array_sum(array_map(fn (array $i) => $i[0]->getPrice() * $i[1], $items));

        return $this->render('cart/show.html.twig', [
            'restaurant' => $restaurant,
            'items' => $items,
            'total' => $total,
            'missing' => null === $restaurant ? 0 : max(0, $restaurant->getMinimumOrderAmount() - $total),
        ]);
    }

    #[Route('/ajouter/{id}', name: 'app_cart_add', methods: ['POST'])]
    public function add(Product $product, Request $request): Response
    {
        $this->checkToken($request);
        $restaurant = $product->getRestaurant();

        if (!$restaurant->isOpen() || !$product->isAvailable()) {
            $this->addFlash('danger', sprintf("« %s » ne peut pas être commandé pour le moment.", $product->getName()));

            return $this->redirectToRoute('app_home');
        }

        $cart = $this->cartStorage->get();
        try {
            $cart->add($restaurant->getId(), $product->getId(), max(1, $request->request->getInt('quantity', 1)));
            $this->cartStorage->save($cart);
            $this->addFlash('success', sprintf('« %s » ajouté au panier.', $product->getName()));
        } catch (CartBelongsToAnotherRestaurant $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_restaurant', ['id' => $restaurant->getId()]);
    }

    /** Mettre 0 retire le produit (retour P18). */
    #[Route('/quantite/{id}', name: 'app_cart_quantity', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function changeQuantity(int $id, Request $request): Response
    {
        $this->checkToken($request);
        $cart = $this->cartStorage->get();
        $cart->changeQuantity($id, $request->request->getInt('quantity'));
        $this->cartStorage->save($cart);

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/vider', name: 'app_cart_clear', methods: ['POST'])]
    public function clear(Request $request): Response
    {
        $this->checkToken($request);
        $cart = $this->cartStorage->get();
        $cart->clear();
        $this->cartStorage->save($cart);
        $this->addFlash('success', 'Votre panier est vide.');

        return $this->redirectToRoute('app_home');
    }

    /** Pour commander, il faut un compte (annexe A) : la route est réservée aux clients. */
    #[Route('/commander', name: 'app_cart_checkout', methods: ['POST'])]
    public function checkout(Request $request, PlaceOrder $placeOrder, #[CurrentUser] User $customer): Response
    {
        $this->checkToken($request);
        try {
            $order = $placeOrder($customer);
        } catch (OrderRefused $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('app_cart');
        }

        $this->addFlash('success', 'Votre commande est passée et payée. Merci !');

        return $this->redirectToRoute('customer_order', ['id' => $order->getId()]);
    }

    private function checkToken(Request $request): void
    {
        if (!$this->isCsrfTokenValid('cart', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }
    }
}
