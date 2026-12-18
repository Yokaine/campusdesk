<?php

namespace App\Command;

use App\Service\OpenAiClient;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:check-api', description: "Vérifie l'accès à l'API OpenAI (clé, modèle, droits) sans passer par l'interface")]
final class CheckApiCommand extends Command
{
    public function __construct(private readonly OpenAiClient $openAiClient)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            $resultat = $this->openAiClient->repondre(
                'Réponds uniquement par le mot Bonjour.',
                'Test',
                []
            );
        } catch (\Throwable $e) {
            $io->error($e->getMessage());
            $io->note("Vérifiez OPENAI_API_KEY, OPENAI_MODEL dans backend/.env et les droits de votre compte.");

            return Command::FAILURE;
        }

        $io->success('Accès API OK — réponse du modèle : '.$resultat['texte']);

        return Command::SUCCESS;
    }
}