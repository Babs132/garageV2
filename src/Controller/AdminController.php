<?php

namespace App\Controller;

use App\Entity\Ad;
use App\Form\AdType;
use App\Repository\AdRepository;
use App\Repository\UserRepository;
use App\Repository\BrandRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    #[Route('/', name: 'admin_dashboard')]
    public function index(AdRepository $adRepo, UserRepository $userRepo, BrandRepository $brandRepo): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'stats' => [
                'ads' => $adRepo->count([]),
                'users' => $userRepo->count([]),
                'brands' => $brandRepo->count([]),
            ],
            'ads' => $adRepo->findBy([], ['id' => 'DESC'], 5), // Les 5 dernières annonces
        ]);
    }

    #[Route('/ads/new', name: 'admin_ads_create')]
    public function create(Request $request, EntityManagerInterface $manager, SluggerInterface $slugger): Response
    {
        $ad = new Ad();
        $form = $this->createForm(AdType::class, $ad);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ad->setAuthor($this->getUser());

            if (empty($ad->getSlug())) {
                $ad->setSlug(strtolower($slugger->slug($ad->getTitle())));
            }

            $manager->persist($ad);
            $manager->flush();

            $this->addFlash('success', "L'annonce a bien été créée !");
            return $this->redirectToRoute('ads_show', ['slug' => $ad->getSlug()]);
        }

        return $this->render('admin/ad/new.html.twig', [
            'form' => $form->createView()
        ]);
    }
}