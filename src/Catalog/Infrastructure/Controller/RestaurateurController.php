<?php

namespace App\Catalog\Infrastructure\Controller;

use App\Catalog\Application\AddProduct;
use App\Catalog\Application\ChangeProduct;
use App\Catalog\Application\ProductData;
use App\Catalog\Application\ToggleProductAvailability;
use App\Catalog\Application\ToggleRestaurantOpening;
use App\Catalog\Domain\Product;
use App\Catalog\Infrastructure\Form\ProductType;
use App\Catalog\Infrastructure\Security\CurrentRestaurant;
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

        return $this->render('restaurateur/dashboard.html.twig', [
            'restaurant' => $restaurant,
            'latestOrders' => \array_slice($orders->forRestaurant($restaurant), 0, 5),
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

    #[Route('/carte/nouveau', name: 'restaurateur_product_new', methods: ['GET', 'POST'])]
    public function newProduct(Request $request, AddProduct $addProduct): Response
    {
        $data = new ProductData();
        $form = $this->createForm(ProductType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $addProduct($this->currentRestaurant->get(), $data);
            $this->addFlash('success', 'Produit ajouté à la carte.');

            return $this->redirectToRoute('restaurateur_menu');
        }

        return $this->render('restaurateur/product_form.html.twig', ['form' => $form, 'product' => null]);
    }

    #[Route('/carte/{id}/modifier', name: 'restaurateur_product_edit', methods: ['GET', 'POST'], requirements: ['id' => EntityId::PATTERN])]
    public function editProduct(Request $request, Product $product, ChangeProduct $changeProduct): Response
    {
        $this->currentRestaurant->denyUnlessMine($product->getRestaurant());

        $data = ProductData::fromProduct($product);
        $form = $this->createForm(ProductType::class, $data);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $changeProduct($product, $data);
            $this->addFlash('success', 'Produit modifié. Les commandes déjà passées gardent leur prix.');

            return $this->redirectToRoute('restaurateur_menu');
        }

        return $this->render('restaurateur/product_form.html.twig', ['form' => $form, 'product' => $product]);
    }

    #[Route('/carte/{id}/disponibilite', name: 'restaurateur_product_toggle', methods: ['POST'], requirements: ['id' => EntityId::PATTERN])]
    public function toggleProduct(Request $request, Product $product, ToggleProductAvailability $toggleAvailability): Response
    {
        $this->checkToken($request);
        $this->currentRestaurant->denyUnlessMine($product->getRestaurant());
        $toggleAvailability($product);

        $this->addFlash('success', sprintf($product->isAvailable() ? '« %s » est de nouveau proposé.' : '« %s » est masqué : il ne peut plus être commandé.', $product->getName()));

        return $this->redirectToRoute('restaurateur_menu');
    }

    private function checkToken(Request $request): void
    {
        if (!$this->isCsrfTokenValid('restaurateur', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton de sécurité invalide.');
        }
    }
}
