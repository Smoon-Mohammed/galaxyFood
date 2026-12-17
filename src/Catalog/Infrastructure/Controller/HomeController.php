<?php

namespace App\Catalog\Infrastructure\Controller;

use App\Catalog\Domain\RestaurantRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    /** On ne montre que les restaurants ouverts (annexe A, retour P3). */
    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(RestaurantRepository $restaurants): Response
    {
        return $this->render('home/index.html.twig', ['restaurants' => $restaurants->open()]);
    }
}
