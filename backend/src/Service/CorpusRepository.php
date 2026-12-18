<?php

namespace App\Service;

final class CorpusRepository
{
    private string $corpusPath;
    private string $indexPath;

    public function __construct(?string $dataDir = null)
    {
        $dataDir = $dataDir ?? dirname(__DIR__, 2).'/data';
        $this->corpusPath = $dataDir.'/corpus.json';
        $this->indexPath = $dataDir.'/index.json';
    }

    /** @return array<int, array{id:string,titre:string,version:int,texte:string}> */
    public function chargerCorpus(): array
    {
        if (!is_file($this->corpusPath)) {
            throw new \RuntimeException("corpus.json introuvable : {$this->corpusPath}");
        }

        $contenu = json_decode(file_get_contents($this->corpusPath), true);
        if (!is_array($contenu)) {
            throw new \RuntimeException('corpus.json est invalide.');
        }

        return $contenu;
    }

    /**
     * @return array{modele:string, passages: array<int, array{id:string,titre:string,texte:string,embedding: float[]}>}|null
     *         null si l'index n'a pas encore été généré (app:index-corpus).
     */
    public function chargerIndex(): ?array
    {
        if (!is_file($this->indexPath)) {
            return null;
        }

        $contenu = json_decode(file_get_contents($this->indexPath), true);

        return is_array($contenu) ? $contenu : null;
    }

    public function enregistrerIndex(array $index): void
    {
        file_put_contents(
            $this->indexPath,
            json_encode($index, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    public function indexPath(): string
    {
        return $this->indexPath;
    }

    public function corpusPath(): string
    {
        return $this->corpusPath;
    }
}