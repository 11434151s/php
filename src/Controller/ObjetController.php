<?php

namespace App\Controller;

use App\Entity\Objet;
use App\Form\Objet1Type;
use App\Repository\ObjetRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;

#[Route('/objet')]
final class ObjetController extends AbstractController
{
    #[Route(name: 'app_objet_index', methods: ['GET'])]
    public function index(Request $request, ObjetRepository $objetRepository): Response
    {
        $search = $request->query->get('search', '');
        $categorie = $request->query->get('categorie', '');
        $statut = $request->query->get('statut', '');
        
        $objets = $objetRepository->search($search, $categorie, $statut);
        
        return $this->render('objet/index.html.twig', [
            'objets' => $objets,
            'search' => $search,
            'categorie' => $categorie,
            'statut' => $statut,
        ]);
    }

    #[Route('/new', name: 'app_objet_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $objet = new Objet();

        $objet->setDatePublication(new \DateTime());
        $objet->setStatut('En attente');
        
        $session = $request->getSession();
        $userId = $session->get('user_id', null);
        
        if ($userId !== null) {
            $objet->setProprietaireId($userId);
        } else {
            $objet->setProprietaireId(1);
        }
        
        $form = $this->createForm(Objet1Type::class, $objet);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Gestion de l'upload d'image
            $imageFile = $form->get('Image')->getData();
            
            if ($imageFile) {
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();
                
                try {
                    $imageFile->move(
                        $this->getParameter('kernel.project_dir').'/public/uploads/objets',
                        $newFilename
                    );
                    $objet->setImage($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors de l\'upload de l\'image.');
                }
            } else {
                
                $objet->setImage('placeholder.svg');
            }
            
            $entityManager->persist($objet);
            $entityManager->flush();

            return $this->redirectToRoute('app_objet_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('objet/new.html.twig', [
            'objet' => $objet,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}', name: 'app_objet_show', methods: ['GET'])]
    public function show(Objet $objet): Response
    {
        return $this->render('objet/show.html.twig', [
            'objet' => $objet,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_objet_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Objet $objet, EntityManagerInterface $entityManager, SluggerInterface $slugger): Response
    {
        $oldImage = $objet->getImage();
        
        $form = $this->createForm(Objet1Type::class, $objet);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Gestion de l'upload d'image
            $imageFile = $form->get('Image')->getData();
            
            if ($imageFile) {
    
                if ($oldImage && $oldImage !== 'placeholder.svg') {
                    $oldImagePath = $this->getParameter('kernel.project_dir').'/public/uploads/objets/'.$oldImage;
                    if (file_exists($oldImagePath)) {
                        unlink($oldImagePath);
                    }
                }
                
                $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
                $safeFilename = $slugger->slug($originalFilename);
                $newFilename = $safeFilename.'-'.uniqid().'.'.$imageFile->guessExtension();
                
                try {
                    $imageFile->move(
                        $this->getParameter('kernel.project_dir').'/public/uploads/objets',
                        $newFilename
                    );
                    $objet->setImage($newFilename);
                } catch (FileException $e) {
                    $this->addFlash('error', 'Erreur lors de l\'upload de l\'image.');
                }
            } else {
    
                $objet->setImage($oldImage);
            }
            
            $entityManager->flush();

            return $this->redirectToRoute('app_objet_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('objet/edit.html.twig', [
            'objet' => $objet,
            'form' => $form->createView(),
        ]);
    }


    #[Route('/{id}', name: 'app_objet_delete', methods: ['POST'])]
    public function delete(Request $request, Objet $objet, EntityManagerInterface $entityManager): Response
    {
        $token = $request->request->get('_token');
        if ($this->isCsrfTokenValid('delete'.$objet->getId(), $token)) {
            $entityManager->remove($objet);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_objet_index', [], Response::HTTP_SEE_OTHER);
    }

     #[Route('/{id}/details', name: 'app_objet_details_public', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function detailsPublic(Objet $objet): Response
    {
        return $this->render('objet/details_public.html.twig', [
            'objet' => $objet,
        ]);
    }
}
