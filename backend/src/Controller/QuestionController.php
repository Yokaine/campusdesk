<?php

namespace App\Controller;

use App\Service\OpenAiClient;
use App\Service\PromptLibrary;
use App\Service\RagSearchService;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class QuestionController
{
    private const LONGUEUR_MAX = 1000;

    public function __construct(
        private readonly RagSearchService $ragSearchService,
        private readonly OpenAiClient $openAiClient,
    ) {
    }

    #[Route('/api/question', name: 'api_question', methods: ['POST'])]
    public function poser(Request $request): JsonResponse
    {
        $contenu = json_decode($request->getContent(), true);
        $question = is_array($contenu) && is_string($contenu['question'] ?? null)
            ? trim($contenu['question'])
            : '';

        // Validation stricte : aucun appel au modèle si la question est invalide.
        if ($question === '' || mb_strlen($question) > self::LONGUEUR_MAX) {
            return new JsonResponse([
                'error' => 'question_invalide',
                'message' => $question === ''
                    ? 'La question est vide.'
                    : 'La question dépasse '.self::LONGUEUR_MAX.' caractères.',
            ], 400);
        }

        $debut = microtime(true);

        try {
            $passages = $this->ragSearchService->rechercher($question, 3);
        } catch (\Throwable $e) {
            return new JsonResponse([
                'error' => 'recherche_impossible',
                'message' => $e->getMessage(),
            ], 502);
        }

        try {
            $resultat = $this->openAiClient->repondre(PromptLibrary::get('B'), $question, $passages);
        } catch (\Throwable $e) {
            return new JsonResponse([
                'error' => 'modele_indisponible',
                'message' => $e->getMessage(),
            ], 502);
        }

        $dureeMs = (int) round((microtime(true) - $debut) * 1000);

        return new JsonResponse([
            'reponse' => $resultat['texte'],
            'disclaimer' => 'Réponse générée par IA, vérifiez les sources',
            'sources' => array_map(
                static fn (array $p) => [
                    'id' => $p['id'],
                    'titre' => $p['titre'],
                    'score' => round($p['score'], 4),
                ],
                $passages
            ),
            'tokens' => $resultat['tokens'],
            'duree_ms' => $dureeMs,
        ]);
    }
}