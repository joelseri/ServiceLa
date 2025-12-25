<?php

namespace App\Command;

use App\Entity\Provider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:create-test-provider',
    description: 'Creates a test provider.',
)]
class CreateTestProviderCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $provider = new Provider();
        $provider->setName('Test Provider');
        $provider->setPhone('0123456789');
        $provider->setDescription('Description test');
        $provider->setStatus('active');
        $provider->setRatingAverage(4.5);

        $this->entityManager->persist($provider);
        $this->entityManager->flush();

        $output->writeln('Provider créé avec ID: ' . $provider->getId());

        return Command::SUCCESS;
    }
}