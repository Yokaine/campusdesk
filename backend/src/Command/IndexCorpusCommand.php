<?php

namespace App\Command;

use App\Service\CorpusRepository;
use App\Service\OpenAiClient;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:index-corpus', description: 'Calcule les embeddings des passages du corpus et écrit data/index.json')]
final class IndexCorpusCommand extends Command
{
    public function __construct(
        private readonly CorpusRepository $corpusRepository,
        private readonly OpenAiClient $openAiClient,
        private readonly string $modeleEmbedding,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $passages = $this->corpusRepository->chargerCorpus();

        $io->section('Indexation de '.count($passages).' passage(s)');

        $passagesIndexes = [];
        foreach ($passages as $passage) {
            $texte = $passage['titre'].' — '.$passage['texte'];

            try {
                $vecteur = $this->openAiClient->embedding($texte);
            } catch (\Throwable $e) {
                $io->error("Échec sur {$passage['id']} : ".$e->getMessage());

                return Command::FAILURE;
            }

            $passagesIndexes[] = [
                'id' => $passage['id'],
                'titre' => $passage['titre'],
                'version' => $passage['version'],
                'texte' => $passage['texte'],
                'embedding' => $vecteur,
            ];

            $io->writeln(sprintf('  ✓ %s — %s (%d dimensions)', $passage['id'], $passage['titre'], count($vecteur)));
        }

        $this->corpusRepository->enregistrerIndex([
            'modele' => $this->modeleEmbedding,
            'genere_le' => (new \DateTimeImmutable())->format(DATE_ATOM),
            'passages' => $passagesIndexes,
        ]);

        $io->success('Index écrit dans '.$this->corpusRepository->indexPath());

        return Command::SUCCESS;
    }
}