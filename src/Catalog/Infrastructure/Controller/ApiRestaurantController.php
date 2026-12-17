<?php

namespace App\Catalog\Infrastructure\Controller;

use App\Catalog\Domain\Dish;
use App\Catalog\Domain\Restaurant;
use App\Catalog\Domain\RestaurantRepository;
use App\Shared\Infrastructure\Routing\EntityId;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/** API mobile, partie restaurants : comme sur le site, seuls les restaurants ouverts et les plats disponibles. */
#[Route('/api/v1/restaurants', stateless: true)]
final class ApiRestaurantController
{
    #[Route('', name: 'api_restaurants', methods: ['GET'])]
    public function index(RestaurantRepository $restaurants): Response
    {
        return new JsonResponse(['restaurants' => array_map($this->summary(...), $restaurants->open())]);
    }

    #[Route('/{id}', name: 'api_restaurant', methods: ['GET'], requirements: ['id' => EntityId::PATTERN])]
    public function show(Restaurant $restaurant): Response
    {
        if (!$restaurant->isOpen()) {
            throw new NotFoundHttpException();
        }

        return new JsonResponse($this->summary($restaurant) + [
            'menu' => array_map(fn (array $rubrique) => [
                'section' => $rubrique['section']->value,
                'label' => $rubrique['section']->label(),
                'dishes' => array_map(fn (Dish $dish) => [
                    'id' => $dish->getId(),
                    'name' => $dish->getName(),
                    'description' => $dish->getDescription(),
                    'price' => $dish->getPrice()->cents(),
                ], $rubrique['dishes']),
            ], array_values($restaurant->getAvailableMenu())),
        ]);
    }

    /** @return array<string, mixed> */
    private function summary(Restaurant $restaurant): array
    {
        return [
            'id' => $restaurant->getId(),
            'name' => $restaurant->getName(),
            'address' => $restaurant->getAddress(),
            'cuisineType' => $restaurant->getCuisineType(),
            'minimumOrderAmount' => $restaurant->getMinimumOrderAmount()->cents(),
        ];
    }
}
