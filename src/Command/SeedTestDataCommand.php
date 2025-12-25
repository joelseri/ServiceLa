<?php

namespace App\Command;

use App\Entity\Category;
use App\Entity\Zone;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:seed-test-data',
    description: 'Crée les données de test (catégories + zones)',
)]
class SeedTestDataCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        try {
            // Créer les catégories
            $categories = [
                [
                    'name' => 'Électricité',
                    'keywords' => ['electricien', 'électricien', 'electrique', 'electricité'],
                    'description' => 'Services d\'électricité et électriciens'
                ],
                [
                    'name' => 'Plomberie',
                    'keywords' => ['plombier', 'plomberie', 'tuyauterie'],
                    'description' => 'Services de plomberie'
                ],
                [
                    'name' => 'Ménage',
                    'keywords' => ['menage', 'ménage', 'nettoyage'],
                    'description' => 'Services de ménage et nettoyage'
                ],
                [
                    'name' => 'Coiffure',
                    'keywords' => ['coiffeur', 'coiffure', 'barbier'],
                    'description' => 'Services de coiffure'
                ],
            ];

            foreach ($categories as $catData) {
                $existing = $this->entityManager->getRepository(Category::class)->findOneBy(['name' => $catData['name']]);
                if (!$existing) {
                    $category = new Category();
                    $category->setName($catData['name']);
                    $category->setDescription($catData['description']);
                    $category->setSearchKeywords($catData['keywords']);
                    $this->entityManager->persist($category);
                    $io->success('✓ Catégorie créée: ' . $catData['name']);
                } else {
                    $io->info('- Catégorie existante: ' . $catData['name']);
                }
            }

            // Créer les zones
            $zones = [
                ['name' => 'Casablanca', 'code' => 'CAS', 'description' => 'Casablanca et région'],
                ['name' => 'Rabat', 'code' => 'RAB', 'description' => 'Rabat et région'],
                ['name' => 'Marrakech', 'code' => 'MAR', 'description' => 'Marrakech et région'],
                ['name' => 'Fès', 'code' => 'FES', 'description' => 'Fès et région'],
            ];

            foreach ($zones as $zoneData) {
                $existing = $this->entityManager->getRepository(Zone::class)->findOneBy(['name' => $zoneData['name']]);
                if (!$existing) {
                    $zone = new Zone();
                    $zone->setName($zoneData['name']);
                    $zone->setCode($zoneData['code']);
                    $zone->setDescription($zoneData['description']);
                    $this->entityManager->persist($zone);
                    $io->success('✓ Zone créée: ' . $zoneData['name']);
                } else {
                    $io->info('- Zone existante: ' . $zoneData['name']);
                }
            }

            $this->entityManager->flush();
            
            $io->writeln('');
            $io->success('✓ Données de test créées avec succès !');
            $io->writeln('');
            $io->section('Admin Test');
            $io->writeln('  Email: <fg=yellow>admin@test.com</>');
            $io->writeln('  Password: <fg=yellow>admin123</>');
            $io->writeln('');
            $io->writeln('  Admin panel: <fg=cyan>/admin/category</> ou <fg=cyan>/admin/zone</>');

            return Command::SUCCESS;
        } catch (\Exception $e) {
            $io->error('Erreur: ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}

