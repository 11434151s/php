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
    public function index(ObjetRepository $objetRepository, ReservationRepository $reservationRepository): Response
    {
        // Les objets disponibles
        $objetsDisponibles = $objetRepository->findBy(['Statut' => 'Disponible']);
        
        // Les réservations de l'utilisateur connecté (si connecté)
        $reservations = [];
        $user = $this->getUser();
        
        if ($user) {
            // Pour l'instant, on affiche toutes les réservations
            // TODO: Filtrer par utilisateur quand la relation User-Reservation sera ajoutée
            $reservations = $reservationRepository->findAll();
        }
        
        return $this->render('home.html.twig', [
            'objets' => $objetsDisponibles,
            'reservations' => $reservations,
        ]);
    }
}
