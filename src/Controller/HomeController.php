<?php

namespace App\Controller;

use App\Repository\AdRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    #[Route('/', name: 'homepage')]
    public function index(AdRepository $adRepository): Response
    {
        // Récupère les 3 dernières annonces enregistrées en base de données
        $ads = $adRepository->findBy([], ['id' => 'DESC'], 3);

        return $this->render('home.html.twig', [
            'ads' => $ads,
        ]);
    }
}