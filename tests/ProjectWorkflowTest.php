<?php

namespace App\Tests;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class ProjectWorkflowTest extends WebTestCase
{
    private KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();
        $entityManager = $this->client->getContainer()->get(EntityManagerInterface::class);
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);

        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);
    }

    public function testAnonymousVisitorsMustAuthenticateForPrivatePages(): void
    {
        $client = $this->client;

        foreach (['/chantiers', '/clients', '/profil'] as $path) {
            $client->request('GET', $path);

            self::assertResponseRedirects('/login');
        }

        $client->request('GET', '/admin');

        self::assertResponseRedirects('/admin/login');
    }

    public function testArtisanCanManageAProjectFromRegistrationToMeasurements(): void
    {
        $client = $this->client;
        $client->request('GET', '/register');

        $client->submitForm('Créer mon compte →', [
            'registration_form[name]' => 'Camille Artisan',
            'registration_form[email]' => 'camille@example.test',
            'registration_form[companyName]' => 'Entreprise Test',
            'registration_form[siret]' => '12345678901234',
            'registration_form[plainPassword]' => 'motdepasse',
            'registration_form[agreeTerms]' => '1',
        ]);
        $client->followRedirect();
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Mes chantiers');

        $client->request('GET', '/logout');
        self::assertResponseRedirects('/login');

        $client->request('GET', '/login');
        $client->submitForm('Se connecter', [
            '_username' => 'camille@example.test',
            '_password' => 'motdepasse',
        ]);
        $client->followRedirect();
        $client->followRedirect();

        self::assertResponseIsSuccessful();

        $client->request('GET', '/profil');
        $client->submitForm('Enregistrer', [
            'profile_form[name]' => 'Camille Artisan',
            'profile_form[email]' => 'camille@example.test',
            'profile_form[companyName]' => 'Entreprise Test',
            'profile_form[companySiret]' => '12345678901234',
            'profile_form[companyAddress]' => '10 rue des Artisans, Paris',
        ]);
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.flash-success', 'Votre profil a bien été mis à jour.');

        $client->request('GET', '/clients/nouveau');
        $client->submitForm('Enregistrer le client', [
            'client[fullName]' => 'Alexandre Client',
            'client[address]' => '12 rue du Chantier, Paris',
            'client[phone]' => '0102030405',
            'client[email]' => 'alexandre@example.test',
        ]);
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Mes clients');
        self::assertSelectorTextContains('.client-card', 'Alexandre Client');

        $crawler = $client->request('GET', '/chantiers/nouveau');
        $clientId = $crawler->filter('select[name="project[client]"] option')->first()->attr('value');
        self::assertNotNull($clientId);

        $client->submitForm('Créer le chantier', [
            'project[name]' => 'Rénovation du séjour',
            'project[client]' => $clientId,
        ]);
        $crawler = $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.project-list', 'Rénovation du séjour');
        self::assertSelectorTextContains('.project-status', 'Brouillon');

        $projectPath = $crawler->filter('.project-row')->first()->attr('href');
        self::assertNotNull($projectPath);
        self::assertMatchesRegularExpression('~^/chantiers/\d+$~', $projectPath);
        $projectId = (int) substr($projectPath, strlen('/chantiers/'));

        $client->request('GET', $projectPath);
        $client->submitForm('Ajouter la zone', [
            'zone[name]' => 'Séjour',
        ]);
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.saved-zones', 'Séjour');

        $temporaryImage = tempnam(sys_get_temp_dir(), 'saasbat-e2e-');
        self::assertNotFalse($temporaryImage);
        $storedPhoto = null;
        try {
            $imageContents = base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/B9sAAAAASUVORK5CYII=',
                true,
            );
            self::assertIsString($imageContents);
            self::assertNotFalse(file_put_contents($temporaryImage, $imageContents));

            $crawler = $client->request('GET', $projectPath);
            $form = $crawler->filter('form.photo-upload-form')->form();
            $form['photo_upload[file]']->upload(new UploadedFile(
                $temporaryImage,
                'chantier.png',
                'image/png',
                UPLOAD_ERR_OK,
                true,
            ));
            $client->submit($form);
            $client->followRedirect();

            self::assertResponseIsSuccessful();
            self::assertSelectorExists('.photo-gallery img');
            $photoUrl = $client->getCrawler()->filter('.photo-gallery img')->attr('src');
            self::assertNotNull($photoUrl);
            $storedPhoto = dirname(__DIR__).'/public'.$photoUrl;
            self::assertFileExists($storedPhoto);
        } finally {
            if (null !== $storedPhoto && is_file($storedPhoto) && !unlink($storedPhoto)) {
                throw new \RuntimeException(sprintf('Unable to remove test upload "%s".', $storedPhoto));
            }

            if (is_file($temporaryImage) && !unlink($temporaryImage)) {
                throw new \RuntimeException(sprintf('Unable to remove temporary image "%s".', $temporaryImage));
            }
        }

        $client->request('GET', sprintf('/chantiers/%d/cotes', $projectId));

        $client->submitForm('Enregistrer la cote', [
            'measurement[name]' => 'Mur principal',
            'measurement[wallType]' => 'interior',
            'measurement[supportCondition]' => 'good',
            'measurement[width]' => '4',
            'measurement[height]' => '3',
            'measurement[specificities]' => '',
        ]);
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.measurement-list', 'Mur principal');
        self::assertSelectorTextContains('.measurement-list', '12,00 m²');

        $client->request('GET', $projectPath);
        $client->submitForm('Enregistrer', ['status' => 'completed']);
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.project-current-status', 'Terminé');

        $client->request('GET', '/chantiers');
        self::assertSelectorTextContains('.empty-state', 'Aucun chantier en cours');

        $client->request('GET', '/chantiers?show_completed=1');
        self::assertSelectorTextContains('.project-list', 'Rénovation du séjour');
    }
}
