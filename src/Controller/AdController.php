<?php

namespace App\Controller;

use App\Entity\Ad;
use App\Entity\Comment;
use App\Form\AdType;
use App\Form\CommentType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class AdController extends AbstractController
{
    #[Route('/ads', name: 'ads_index')]
    public function index(EntityManagerInterface $manager): Response
    {
        $ads = $manager->getRepository(Ad::class)->findAll();

        return $this->render('ad/index.html.twig', [
            'ads' => $ads,
        ]);
    }

    #[Route('/ads/new', name: 'ads_create')]
    #[IsGranted('ROLE_USER')]
    public function create(Request $request, EntityManagerInterface $manager): Response
    {
        $ad = new Ad();
        $form = $this->createForm(AdType::class, $ad);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $ad->setAuthor($this->getUser());

            $manager->persist($ad);
            $manager->flush();

            $this->addFlash('success', "L'annonce a bien été enregistrée !");

            return $this->redirectToRoute('ads_show', [
                'slug' => $ad->getSlug()
            ]);
        }

        return $this->render('ad/new.html.twig', [
            'form' => $form->createView()
        ]);
    }

    #[Route('/ads/{slug}', name: 'ads_show')]
    public function show(
        #[MapEntity(mapping: ['slug' => 'slug'])] Ad $ad, 
        Request $request, 
        EntityManagerInterface $manager
    ): Response {
        $comment = new Comment();
        $form = $this->createForm(CommentType::class, $comment);

        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->denyAccessUnlessGranted('ROLE_USER');

            $comment->setAd($ad)
                    ->setAuthor($this->getUser());

            $manager->persist($comment);
            $manager->flush();

            $this->addFlash('success', "Votre commentaire a bien été pris en compte !");

            return $this->redirectToRoute('ads_show', ['slug' => $ad->getSlug()]);
        }

        return $this->render('ad/show.html.twig', [
            'ad' => $ad,
            'commentForm' => $form->createView()
        ]);
    }

    #[Route('/ads/{slug}/edit', name: 'ads_edit')]
    #[IsGranted('ROLE_USER')]
    public function edit(
        #[MapEntity(mapping: ['slug' => 'slug'])] Ad $ad, 
        Request $request, 
        EntityManagerInterface $manager
    ): Response {
        if ($this->getUser() !== $ad->getAuthor() && !$this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', "Vous n'êtes pas autorisé à modifier cette annonce.");
            return $this->redirectToRoute('ads_show', ['slug' => $ad->getSlug()]);
        }

        $form = $this->createForm(AdType::class, $ad);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $manager->flush();

            $this->addFlash('success', "L'annonce a bien été modifiée !");

            return $this->redirectToRoute('ads_show', ['slug' => $ad->getSlug()]);
        }

        return $this->render('ad/edit.html.twig', [
            'form' => $form->createView(),
            'ad' => $ad
        ]);
    }

    #[Route('/ads/{slug}/delete', name: 'ads_delete')]
    #[IsGranted('ROLE_USER')]
    public function delete(
        #[MapEntity(mapping: ['slug' => 'slug'])] Ad $ad, 
        EntityManagerInterface $manager
    ): Response {
        if ($this->getUser() !== $ad->getAuthor() && !$this->isGranted('ROLE_ADMIN')) {
            $this->addFlash('error', "Vous n'êtes pas autorisé à supprimer cette annonce.");
            return $this->redirectToRoute('ads_show', ['slug' => $ad->getSlug()]);
        }

        $manager->remove($ad);
        $manager->flush();

        $this->addFlash('success', "L'annonce a bien été supprimée.");

        return $this->redirectToRoute('ads_index');
    }
}