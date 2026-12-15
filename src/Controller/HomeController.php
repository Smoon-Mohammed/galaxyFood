<?php

namespace App\Controller;

use App\Atelier\AtelierDeux;
use App\Repository\RestaurantRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    /** On ne montre que les restaurants ouverts (annexe A, retour P3). */
    #[Route('/', name: 'app_home')]
    public function index(RestaurantRepository $restaurants): Response
    {
        return $this->render('home/index.html.twig', ['restaurants' => $restaurants->findOpen()]);
    }

    #[Route('/atelier-2', name: 'app_atelier_2')]
    public function atelier(): Response
    {
        return $this->render('home/atelier2.html.twig', [
            'glossaire' => AtelierDeux::glossaire(),
            'motsRouges' => AtelierDeux::motsRouges(),
            'frise' => AtelierDeux::frise(),
            'samedi' => AtelierDeux::samediSoir(),
            'regles' => AtelierDeux::regles(),
            'userStories' => AtelierDeux::userStories(),
            'quiDecide' => AtelierDeux::quiDecide(),
            'pointsFlous' => AtelierDeux::pointsFlous(),
            'contextes' => AtelierDeux::contextes(),
            'fleches' => AtelierDeux::fleches(),
        ]);
    }
}
