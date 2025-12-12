<?php

namespace App\Controller;

use App\Repository\ObjetRepository;
use App\Repository\ReservationRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class HomeController extends AbstractController
{
    #[Route('/', name: 'home')]
    public function index(Request $request, ObjetRepository $objetRepository, ReservationRepository $reservationRepository): Response
    {
        //  les objets disponibles
        $objetsDisponibles = $objetRepository->findBy(['Statut' => 'Disponible']);
        
        //  les réservations de l'utilisateur 
        $session = $request->getSession();
        $userId = $session->get('user_id', null);
        
        //  toutes les réservations 
        $reservations = $reservationRepository->findAll();
        
        return $this->render('home.html.twig', [
            'objets' => $objetsDisponibles,
            'reservations' => $reservations,
        ]);
    }
}
