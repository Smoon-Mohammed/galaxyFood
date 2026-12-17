<?php

namespace App\Ordering\Infrastructure\Controller;

use App\Catalog\Domain\Product;
use App\Identity\Domain\User;
use App\Ordering\Application\AddToCart;
use App\Ordering\Application\ChangeCartQuantity;
use App\Ordering\Application\ClearCart;
use App\Ordering\Application\PlaceOrder;
use App\Ordering\Application\ViewCart;
use App\Ordering\Domain\Cart;
use App\Ordering\Domain\CartBelongsToAnotherRestaurant;
use App\Ordering\Domain\OrderRefused;
use App\Ordering\Domain\ProductCannotBeOrdered;
use App\Shared\Infrastructure\Routing\EntityId;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Le panier, puis « Passer commande ». Chaque action appelle un cas d'usage. */
#[Route('/panier')]
final class CartController extends AbstractController
{
    private const INVALID_QUANTITY = 'Indiquez une quantité entre 1 et '.Cart::MAX_QUANTITY.'.';

    #[Route('', name: 'app_cart', methods: ['GET'])]
    public function show(ViewCart $viewCart): Response
    {
        $cart = $viewCart();

        return $this->render('cart/show.html.twig', [
            'restaurant' => $cart->restaurant,
            'items' => $cart->items,
            'total' => $cart->total,
            'missing' => $cart->missing,
        ]);
    }

    #[Route('/ajouter/{id}', name: 'app_cart_add', methods: ['POST'], requirements: ['id' => EntityId::PATTERN])]
    public function add(Product $product, Request $request, AddToCart $addToCart): Response
    {
        $this->checkToken($request);
        // On revient sur le produit ajouté, pas en haut de la carte.
        $backToProduct = $this->redirectToRoute('app_restaurant', [
            'id' => $product->getRestaurant()->getId(),
            '_fragment' => 'produit-'.$product->getId(),
        ]);

        $quantity = $this->quantity($request);
        if (null === $quantity || $quantity < 1) {
            $this->addFlash('danger', self::INVALID_QUANTITY);

            return $backToProduct;
        }

        try {
            $addToCart($product, $quantity);
            $this->addFlash('success', sprintf('« %s » ajouté au panier.', $product->getName()));
        } catch (ProductCannotBeOrdered $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('app_home');
        } catch (CartBelongsToAnotherRestaurant $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $backToProduct;
    }

    #[Route('/quantite/{id}', name: 'app_cart_quantity', methods: ['POST'], requirements: ['id' => EntityId::PATTERN])]
    public function changeQuantity(int $id, Request $request, ChangeCartQuantity $changeQuantity): Response
    {
        $this->checkToken($request);
        $quantity = $this->quantity($request);
        if (null === $quantity) {
            $this->addFlash('danger', self::INVALID_QUANTITY);
        } else {
            $changeQuantity($id, $quantity);
        }

        return $this->redirectToRoute('app_cart');
    }

    #[Route('/vider', name: 'app_cart_clear', methods: ['POST'])]
    public function clear(Request $request, ClearCart $clearCart): Response
    {
        $this->checkToken($request);
        $clearCart();
        $this->addFlash('success', 'Votre panier est vide.');

        // Vidé depuis la carte d'un autre restaurant : on reste sur cette carte pour commander.
        $restaurantId = $request->request->getString('restaurant');
        if (1 === preg_match('/^'.EntityId::PATTERN.'$/D', $restaurantId)) {
            return $this->redirectToRoute('app_restaurant', ['id' => $restaurantId]);
        }

        return $this->redirectToRoute('app_home');
    }

    /** Pour commander, il faut un compte client (annexe A) : la route est protégée dans security.yaml. */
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

    /** Null si le champ est vide ou n'est pas un nombre entier. */
    private function quantity(Request $request): ?int
    {
        $quantity = filter_var($request->request->getString('quantity', '1'), \FILTER_VALIDATE_INT);

        return false === $quantity ? null : $quantity;
    }

    private function checkToken(Request $request): void
    {
        if (!$this->isCsrfTokenValid('cart', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }
    }
}
