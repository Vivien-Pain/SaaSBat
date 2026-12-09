<?php

namespace App\Tests;

use App\Entity\Company;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class AbstractWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();
        $this->entityManager = $this->client->getContainer()->get(EntityManagerInterface::class);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($this->entityManager);

        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    /**
     * @return array{Company, User}
     */
    protected function createArtisan(
        string $email,
        string $companyName,
        string $userName,
        ?string $address = null,
        string $siret = '12345678901234',
    ): array {
        $company = (new Company())
            ->setName($companyName)
            ->setSiret($siret);
        if (null !== $address) {
            $company->setAddress($address);
        }

        $user = (new User())
            ->setEmail($email)
            ->setPassword('unused-password')
            ->setName($userName)
            ->setCompany($company);

        $this->persistAndFlush($company, $user);

        return [$company, $user];
    }

    protected function persistAndFlush(object ...$entities): void
    {
        foreach ($entities as $entity) {
            $this->entityManager->persist($entity);
        }
        $this->entityManager->flush();
    }
}
