<?php

require_once __DIR__.'/vendor/autoload.php';

use App\Entity\Provider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Dotenv\Dotenv;

$dotenv = new Dotenv();
$dotenv->load(__DIR__.'/.env');

$kernel = new \App\Kernel($_SERVER['APP_ENV'] ?? 'dev', true);
$kernel->boot();

$entityManager = $kernel->getContainer()->get(EntityManagerInterface::class);

$provider = new Provider();
$provider->setName('Test Provider');
$provider->setPhone('0123456789');
$provider->setDescription('Description test');
$provider->setStatus('active');
$provider->setRatingAverage(4.5);

$entityManager->persist($provider);
$entityManager->flush();

echo "Provider créé avec ID: " . $provider->getId() . "\n";