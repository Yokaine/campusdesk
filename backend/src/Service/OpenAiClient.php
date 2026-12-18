<?php

namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;

final class OpenAiClient
{
    private const BASE_URL = 'https://api.openai.com/v1';
    private const TIMEOUT_SECONDES = 30;

    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly string $apiKey,
        private readonly string $modeleChat,
        private readonly string $modeleEmbedding,
        private readonly string $baseUrl,
    ) {
    }

    /**
     * Calcule l'embedding d'un texte (titre + texte d'un passage, ou question).
     *
     * @return float[]
     */
    public function embedding(string $texte): array
    {
        $this->verifierCle();

        $reponse = $this->requete('POST', '/embeddings', [
            'model' => $this->modeleEmbedding,
            'input' => $texte,
        ]);

        return $reponse['data'][0]['embedding'] ?? throw new \RuntimeException(
            "Réponse d'embedding inattendue : ".json_encode($reponse)
        );
    }

    /**
     * Interroge le modèle de chat avec la question et les passages retrouvés.
     *
     * @param array<int, array{id:string,titre:string,texte:string,score?:float}> $passages
     *
     * @return array{texte:string, tokens:int|string}
     */
    public function repondre(string $prompt, string $question, array $passages): array
    {
        $this->verifierCle();

        $contexte = array_map(
            static fn (array $p) => "[{$p['id']}] {$p['titre']}\n{$p['texte']}",
            $passages
        );

        $messageUtilisateur = "Question : {$question}\n\nPassages disponibles :\n"
            .implode("\n\n", $contexte);

        $reponse = $this->requete('POST', '/chat/completions', [
            'model' => $this->modeleChat,
            'messages' => [
                ['role' => 'system', 'content' => $prompt],
                ['role' => 'user', 'content' => $messageUtilisateur],
            ],
            'temperature' => 0.2,
        ]);

        $texte = $reponse['choices'][0]['message']['content']
            ?? throw new \RuntimeException('Réponse de chat inattendue : '.json_encode($reponse));

        return [
            'texte' => trim($texte),
            'tokens' => $reponse['usage']['total_tokens'] ?? 'non disponible',
        ];
    }

    private function requete(string $methode, string $chemin, array $corps): array
    {
        try {
            $reponse = $this->httpClient->request($methode, $this->baseUrl.$chemin, [
                'headers' => [
                    'Authorization' => 'Bearer '.$this->apiKey,
                    'Content-Type' => 'application/json',
                ],
                'json' => $corps,
                'timeout' => self::TIMEOUT_SECONDES,
            ]);

            $statut = $reponse->getStatusCode();
            $donnees = $reponse->toArray(false);

            if ($statut >= 400) {
                $message = $donnees['error']['message'] ?? "Erreur API OpenAI ({$statut}).";
                throw new \RuntimeException($message);
            }

            return $donnees;
        } catch (TransportExceptionInterface $e) {
            throw new \RuntimeException("Impossible de joindre l'API OpenAI (délai dépassé ou réseau) : ".$e->getMessage(), previous: $e);
        }
    }

    private function verifierCle(): void
    {
        if ($this->apiKey === '') {
            throw new \RuntimeException("Aucune clé API configurée (OPENAI_API_KEY dans backend/.env).");
        }
    }
}