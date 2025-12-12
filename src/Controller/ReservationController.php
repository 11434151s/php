<?php

namespace App\Controller;

use App\Entity\Paiement;
use App\Entity\Reservation;
use App\Form\PaiementType;
use App\Form\Reservation1Type;
use App\Repository\ObjetRepository;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/reservation')]
final class ReservationController extends AbstractController
{
    #[Route(name: 'app_reservation_index', methods: ['GET'])]
    public function index(ReservationRepository $reservationRepository): Response
    {
    
        $reservations = $reservationRepository->createQueryBuilder('r')
            ->orderBy('r.DateReservation', 'DESC')
            ->addOrderBy('r.id', 'DESC') 
            ->getQuery()
            ->getResult();
        
        return $this->render('reservation/index.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route('/new', name: 'app_reservation_new', methods: ['GET', 'POST'])]
public function new(Request $request, EntityManagerInterface $entityManager, ObjetRepository $objetRepository): Response
{
    $reservation = new Reservation();
    $reservation->setDateReservation(new \DateTime());
    $reservation->setStatut('En attente');

    $objetId = $request->query->get('objet_id');
    $objet = null;
    if ($objetId) {
        $objet = $objetRepository->find($objetId);
        if ($objet) {
            $reservation->setObjet($objet);
        }
    }

    $form = $this->createForm(Reservation1Type::class, $reservation);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $entityManager->persist($reservation);
        $entityManager->flush();

        return $this->redirectToRoute('app_reservation_payer', [
            'id' => $reservation->getId()
        ], Response::HTTP_SEE_OTHER);
    }

    // Afficher les erreurs si le formulaire n'est pas valide
    if ($form->isSubmitted() && !$form->isValid()) {
        dump($form->getErrors(true));
    }

    return $this->render('reservation/new.html.twig', [
        'reservation' => $reservation,
        'form' => $form->createView(),
        'objet' => $objet,
    ]);
}


    #[Route('/{id}', name: 'app_reservation_show', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function show(Reservation $reservation): Response
    {
        return $this->render('reservation/show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_reservation_edit', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function edit(Request $request, Reservation $reservation, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(Reservation1Type::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            return $this->redirectToRoute('app_reservation_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('reservation/edit.html.twig', [
            'reservation' => $reservation,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/confirmation/{id}', name: 'app_reservation_confirmation', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function confirmation(Reservation $reservation): Response
    {
        // Calculer le montant total pour l'affichage
        $montantTotal = $this->calculateMontantTotal($reservation);
        $detailsCalcul = $this->getDetailsCalcul($reservation);
        
        return $this->render('reservation/confirmation.html.twig', [
            'reservation' => $reservation,
            'montantTotal' => $montantTotal,
            'detailsCalcul' => $detailsCalcul,
        ]);
    }

    #[Route('/{id}/facture', name: 'app_reservation_facture', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function genererFacture(Reservation $reservation): Response
    {
        // Vérifier si dompdf est disponible
        if (!class_exists(\Dompdf\Dompdf::class)) {
            // Si dompdf n'est pas installé, afficher un message d'erreur plus détaillé
            $this->addFlash('error', 'La bibliothèque PDF (dompdf) n\'est pas installée. Veuillez exécuter: composer require dompdf/dompdf');
            return $this->redirectToRoute('app_reservation_confirmation', ['id' => $reservation->getId()]);
        }

        // Calculer le montant total
        $montantTotal = $this->calculateMontantTotal($reservation);
        $detailsCalcul = $this->getDetailsCalcul($reservation);
        
        // Générer le HTML de la facture
        $html = $this->renderView('reservation/facture.html.twig', [
            'reservation' => $reservation,
            'montantTotal' => $montantTotal,
            'detailsCalcul' => $detailsCalcul,
        ]);

        // Créer l'instance Dompdf avec options
        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        
        try {
            $dompdf->render();
        } catch (\Exception $e) {
            $this->addFlash('error', 'Erreur lors de la génération du PDF: ' . $e->getMessage());
            return $this->redirectToRoute('app_reservation_confirmation', ['id' => $reservation->getId()]);
        }

        // Générer le nom du fichier
        $nomFichier = 'Facture_Reservation_' . $reservation->getId() . '_' . date('Y-m-d') . '.pdf';
        
        // Encoder le nom du fichier pour éviter les problèmes avec les caractères spéciaux
        $nomFichierEncoded = rawurlencode($nomFichier);

        // Créer la réponse avec les headers pour forcer la boîte de dialogue "Enregistrer sous"
        $pdfOutput = $dompdf->output();
        $response = new Response($pdfOutput);
        
        // Headers pour forcer le téléchargement avec choix de l'emplacement
        // Utiliser 'attachment' pour forcer la boîte de dialogue "Enregistrer sous"
        $response->headers->set('Content-Type', 'application/pdf');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $nomFichier . '"');
        $response->headers->set('Content-Length', (string) strlen($pdfOutput));
        $response->headers->set('Cache-Control', 'private, no-cache, no-store, must-revalidate, max-age=0');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Content-Transfer-Encoding', 'binary');

        return $response;
    }

   #[Route('/{id}/update-status', name: 'app_reservation_update_status', requirements: ['id' => '\d+'], methods: ['POST'])]
public function updateStatus(Request $request, Reservation $reservation, EntityManagerInterface $entityManager): Response
{
    // Vérification CSRF
    if (!$this->isCsrfTokenValid('update_status' . $reservation->getId(), $request->request->get('_token'))) {
        throw $this->createAccessDeniedException("Token invalide");
    }

    // ⛔ Empêcher modification si le statut est déjà finalisé
    if (in_array($reservation->getStatut(), ['Confirmé', 'Refusé'])) {
        $this->addFlash('error', 'Le statut est déjà finalisé et ne peut plus être modifié.');
        return $this->redirectToRoute('app_reservation_index');
    }

    // Nouveau statut envoyé depuis le formulaire
    $statut = $request->request->get('statut');

    // Vérification statut valide
    if (!in_array($statut, ['En attente', 'Confirmé', 'Refusé'])) {
        $this->addFlash('error', 'Statut invalide.');
        return $this->redirectToRoute('app_reservation_index');
    }

    // Mise à jour du statut
    $reservation->setStatut($statut);
    $entityManager->flush();

    $this->addFlash('success', 'Statut de la réservation mis à jour avec succès.');
    return $this->redirectToRoute('app_reservation_index');
}


    #[Route('/{id}/payer', name: 'app_reservation_payer', requirements: ['id' => '\d+'], methods: ['GET', 'POST'])]
    public function payer(Request $request, Reservation $reservation, EntityManagerInterface $entityManager): Response
    {
        $paiement = new Paiement();
        $paiement->setReservation($reservation);
        
        // Calculer le montant total en fonction de la durée de la réservation
        $montantTotal = $this->calculateMontantTotal($reservation);
        $paiement->setMontant($montantTotal);
        
        // Définir le statut initial
        $paiement->setStatut('En attente');
        
        $form = $this->createForm(PaiementType::class, $paiement);
        $form->handleRequest($request);

        // Debug : afficher les erreurs si le formulaire est soumis mais invalide
        if ($form->isSubmitted()) {
            if (!$form->isValid()) {
                $errors = [];
                foreach ($form->getErrors(true, false) as $error) {
                    $errors[] = $error->getMessage();
                }
                // Afficher aussi les erreurs de chaque champ
                foreach ($form->all() as $child) {
                    if (!$child->isValid()) {
                        foreach ($child->getErrors() as $error) {
                            $errors[] = $child->getName() . ': ' . $error->getMessage();
                        }
                    }
                }
                foreach ($errors as $error) {
                    $this->addFlash('error', $error);
                }
            }
        }

        if ($form->isSubmitted()) {
            // Valider les champs selon le type de paiement
            $typePaiement = $paiement->getTypePaiement();
            $isValid = true;
            
            if ($typePaiement === 'carte') {
                // Récupérer les informations de carte depuis le formulaire
                $numeroCarte = $form->get('numeroCarte')->getData() ?? '';
                $dateExpiration = $form->get('dateExpiration')->getData() ?? '';
                $cvc = $form->get('cvc')->getData() ?? '';
                $nomTitulaire = $form->get('nomTitulaire')->getData() ?? '';
                
                // Validation des champs obligatoires pour carte
                if (empty($numeroCarte)) {
                    $this->addFlash('error', 'Le numéro de carte est obligatoire');
                    $isValid = false;
                } elseif (strlen(str_replace(' ', '', $numeroCarte)) < 13) {
                    $this->addFlash('error', 'Le numéro de carte doit contenir au moins 13 chiffres');
                    $isValid = false;
                } elseif (!preg_match('/^[0-9\s]+$/', $numeroCarte)) {
                    $this->addFlash('error', 'Le numéro de carte ne doit contenir que des chiffres');
                    $isValid = false;
                }
                
                if (empty($dateExpiration)) {
                    $this->addFlash('error', 'La date d\'expiration est obligatoire');
                    $isValid = false;
                } elseif (!preg_match('/^(0[1-9]|1[0-2])\/\d{2}$/', $dateExpiration)) {
                    $this->addFlash('error', 'La date d\'expiration doit être au format MM/AA (ex: 12/25)');
                    $isValid = false;
                }
                
                if (empty($cvc)) {
                    $this->addFlash('error', 'Le CVC est obligatoire');
                    $isValid = false;
                } elseif (strlen($cvc) < 3 || strlen($cvc) > 4 || !preg_match('/^[0-9]+$/', $cvc)) {
                    $this->addFlash('error', 'Le CVC doit contenir 3 ou 4 chiffres');
                    $isValid = false;
                }
                
                if (empty($nomTitulaire)) {
                    $this->addFlash('error', 'Le nom du titulaire est obligatoire');
                    $isValid = false;
                } elseif (strlen($nomTitulaire) < 2) {
                    $this->addFlash('error', 'Le nom du titulaire doit contenir au moins 2 caractères');
                    $isValid = false;
                }
                
                if ($isValid) {
                    // Masquer le numéro de carte (garder seulement les 4 derniers chiffres)
                    $carteMasquee = '**** **** **** ' . substr(str_replace(' ', '', $numeroCarte), -4);
                    $paiement->setInformationsCarte(json_encode([
                        'numero' => $carteMasquee,
                        'expiration' => $dateExpiration,
                        'titulaire' => $nomTitulaire,
                    ]));
                }
            }
            
            // Si le formulaire de base est valide ET nos validations personnalisées sont OK
            if ($form->isValid() && $isValid) {
                // Générer un numéro de transaction
                $paiement->setNumeroTransaction('TXN-' . uniqid());
                $paiement->setDatePaiement(new \DateTime());
                $paiement->setStatut('Payé');
                
                // S'assurer que le montant total calculé est défini
                if (!$paiement->getMontant() || $paiement->getMontant() == '0.00') {
                    $montantTotal = $this->calculateMontantTotal($reservation);
                    $paiement->setMontant($montantTotal);
                }
                
                try {
                    $entityManager->persist($paiement);
                    
                    // Le statut de la réservation reste "En attente" jusqu'à confirmation par l'admin
                    // L'admin pourra confirmer la réservation via la page /reservation
                    $entityManager->flush();
                    
                    $this->addFlash('success', 'Paiement effectué avec succès ! La réservation est en attente de confirmation par l\'administrateur.');
                    return $this->redirectToRoute('app_reservation_confirmation', ['id' => $reservation->getId()], Response::HTTP_SEE_OTHER);
                } catch (\Exception $e) {
                    $this->addFlash('error', 'Erreur lors de l\'enregistrement du paiement : ' . $e->getMessage());
                }
            }
        }

        // Calculer le montant total pour l'affichage
        $montantTotal = $this->calculateMontantTotal($reservation);
        $detailsCalcul = $this->getDetailsCalcul($reservation);
        
        return $this->render('reservation/payer.html.twig', [
            'reservation' => $reservation,
            'form' => $form->createView(),
            'montantTotal' => $montantTotal,
            'detailsCalcul' => $detailsCalcul,
        ]);
    }

    /**
     * Calcule le montant total de location en fonction de la durée de la réservation
     */
    private function calculateMontantTotal(Reservation $reservation): string
    {
        $objet = $reservation->getObjet();
        if (!$objet || !$objet->getMontantLocation() || !$objet->getUniteLocation()) {
            return '0.00';
        }

        $dateDebut = $reservation->getDateDebut();
        $heureDebut = $reservation->getHeureDebut();
        $dateFin = $reservation->getDateFin();
        $heureFin = $reservation->getHeureFin();

        if (!$dateDebut || !$heureDebut || !$dateFin || !$heureFin) {
            return '0.00';
        }

        // Créer les DateTime complets (date + heure)
        $debut = new \DateTime($dateDebut->format('Y-m-d') . ' ' . $heureDebut->format('H:i:s'));
        $fin = new \DateTime($dateFin->format('Y-m-d') . ' ' . $heureFin->format('H:i:s'));

        if ($fin <= $debut) {
            return '0.00';
        }

        // Calculer la différence en secondes
        $diffSeconds = $fin->getTimestamp() - $debut->getTimestamp();
        $montantLocation = (float) $objet->getMontantLocation();
        $uniteLocation = $objet->getUniteLocation();

        $duration = 0;
        $totalPrice = 0;

        switch ($uniteLocation) {
            case 'heure':
                $duration = ceil($diffSeconds / 3600); // Arrondir au supérieur
                $totalPrice = $duration * $montantLocation;
                break;
            case 'jour':
                $duration = ceil($diffSeconds / 86400); // Arrondir au supérieur
                $totalPrice = $duration * $montantLocation;
                break;
            case 'semaine':
                $duration = ceil($diffSeconds / (86400 * 7)); // Arrondir au supérieur
                $totalPrice = $duration * $montantLocation;
                break;
            case 'mois':
                // Approximation : 30 jours par mois
                $duration = ceil($diffSeconds / (86400 * 30));
                $totalPrice = $duration * $montantLocation;
                break;
            case 'an':
                // Approximation : 365 jours par an
                $duration = ceil($diffSeconds / (86400 * 365));
                $totalPrice = $duration * $montantLocation;
                break;
            default:
                return '0.00';
        }

        return number_format($totalPrice, 2, '.', '');
    }

    /**
     * Retourne les détails du calcul pour l'affichage
     */
    private function getDetailsCalcul(Reservation $reservation): ?array
    {
        $objet = $reservation->getObjet();
        if (!$objet || !$objet->getMontantLocation() || !$objet->getUniteLocation()) {
            return null;
        }

        $dateDebut = $reservation->getDateDebut();
        $heureDebut = $reservation->getHeureDebut();
        $dateFin = $reservation->getDateFin();
        $heureFin = $reservation->getHeureFin();

        if (!$dateDebut || !$heureDebut || !$dateFin || !$heureFin) {
            return null;
        }

        // Créer les DateTime complets (date + heure)
        $debut = new \DateTime($dateDebut->format('Y-m-d') . ' ' . $heureDebut->format('H:i:s'));
        $fin = new \DateTime($dateFin->format('Y-m-d') . ' ' . $heureFin->format('H:i:s'));

        if ($fin <= $debut) {
            return null;
        }

        // Calculer la différence en secondes
        $diffSeconds = $fin->getTimestamp() - $debut->getTimestamp();
        $montantLocation = (float) $objet->getMontantLocation();
        $uniteLocation = $objet->getUniteLocation();

        $duration = 0;
        $unitText = '';

        switch ($uniteLocation) {
            case 'heure':
                $duration = ceil($diffSeconds / 3600);
                $unitText = $duration === 1 ? 'heure' : 'heures';
                break;
            case 'jour':
                $duration = ceil($diffSeconds / 86400);
                $unitText = $duration === 1 ? 'jour' : 'jours';
                break;
            case 'semaine':
                $duration = ceil($diffSeconds / (86400 * 7));
                $unitText = $duration === 1 ? 'semaine' : 'semaines';
                break;
            case 'mois':
                $duration = ceil($diffSeconds / (86400 * 30));
                $unitText = $duration === 1 ? 'mois' : 'mois';
                break;
            case 'an':
                $duration = ceil($diffSeconds / (86400 * 365));
                $unitText = $duration === 1 ? 'an' : 'ans';
                break;
            default:
                return null;
        }

        return [
            'duration' => $duration,
            'unitText' => $unitText,
            'montantLocation' => $montantLocation,
            'uniteLocation' => $uniteLocation,
        ];
    }

    #[Route('/{id}', name: 'app_reservation_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function delete(Request $request, Reservation $reservation, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$reservation->getId(), $request->request->get('_token'))) {
            $entityManager->remove($reservation);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_reservation_index', [], Response::HTTP_SEE_OTHER);
    }
}
