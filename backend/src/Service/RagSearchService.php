<?php

namespace App\Service;

final class RagSearchService
{
    public function __construct(
        private readonly CorpusRepository $corpusRepository,
        private readonly OpenAiClient $openAiClient,
    ) {
    }

    /**
     * @return array<int, array{id:string, titre:string, texte:string, score:float}>
     */
    public function rechercher(string $question, int $nombre = 3): array
    {
        $index = $this->corpusRepository->chargerIndex();

        if ($index === null || empty($index['passages'])) {
            throw new \RuntimeException(
                "L'index est vide. Lancez d'abord : php bin/console app:index-corpus"
            );
        }

        $vecteurQuestion = $this->openAiClient->embedding($question);

        $resultats = [];
        foreach ($index['passages'] as $passage) {
            $score = $this->similariteCosinus($vecteurQuestion, $passage['embedding']);
            $resultats[] = [
                'id' => $passage['id'],
                'titre' => $passage['titre'],
                'texte' => $passage['texte'],
                'score' => $score,
            ];
        }

        usort($resultats, static fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_slice($resultats, 0, $nombre);
    }

    /**
     *
     * @param float[] $a
     * @param float[] $b
     */
    private function similariteCosinus(array $a, array $b): float
    {
        if (count($a) !== count($b)) {
            throw new \RuntimeException(
                'Les vecteurs ont des tailles différentes ('.count($a).' vs '.count($b).
                "). Réindexez avec le même modèle d'embeddings pour la question et le corpus."
            );
        }

        $produitScalaire = 0.0;
        $normeA = 0.0;
        $normeB = 0.0;

        foreach ($a as $i => $valeurA) {
            $valeurB = $b[$i];
            $produitScalaire += $valeurA * $valeurB;
            $normeA += $valeurA ** 2;
            $normeB += $valeurB ** 2;
        }

        $normeA = sqrt($normeA);
        $normeB = sqrt($normeB);

        if ($normeA === 0.0 || $normeB === 0.0) {
            throw new \RuntimeException("Un vecteur de norme nulle a été rencontré, impossible de calculer la similarité.");
        }

        return $produitScalaire / ($normeA * $normeB);
    }
}