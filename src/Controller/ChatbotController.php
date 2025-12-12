<?php

namespace App\Controller;

use App\Repository\ObjetRepository;
use App\Repository\ReservationRepository;
use App\Service\ChatbotService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Attribute\Route;

class ChatbotController extends AbstractController
{
    #[Route('/api/chatbot', name: 'app_chatbot', methods: ['POST'])]
    public function chat(
        Request $request, 
        ChatbotService $chatbotService,
        ObjetRepository $objetRepository,
        ReservationRepository $reservationRepository,
        RequestStack $requestStack
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        $message = $data['message'] ?? '';

        if (empty($message)) {
            return new JsonResponse([
                'success' => false,
                'error' => 'Message vide'
            ], 400);
        }

        // Passer les repositories au service pour les requêtes de listing
        $chatbotService->setRepositories($objetRepository, $reservationRepository, $requestStack);

        $response = $chatbotService->getResponse($message);
        $suggestions = $chatbotService->getSuggestions();

        return new JsonResponse([
            'success' => true,
            'response' => $response,
            'suggestions' => $suggestions
        ]);
    }

    #[Route('/api/chatbot/suggestions', name: 'app_chatbot_suggestions', methods: ['GET'])]
    public function getSuggestions(ChatbotService $chatbotService): JsonResponse
    {
        $suggestions = $chatbotService->getSuggestions();

        return new JsonResponse([
            'success' => true,
            'suggestions' => $suggestions
        ]);
    }
}

