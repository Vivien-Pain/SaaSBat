<?php

namespace App\Tests\Functional;

use App\Entity\Client as ProjectClient;
use App\Entity\Kit;
use App\Entity\KitMaterial;
use App\Entity\Material;
use App\Entity\Measurement;
use App\Entity\Photo;
use App\Entity\Project;
use App\Entity\Zone;
use App\Tests\AbstractWebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final class ProjectAndMeasurementTest extends AbstractWebTestCase
{
    public function testListsCanBeSearchedAndProjectsFilteredByEachStatus(): void
    {
        [$company, $user] = $this->createArtisan('filters@example.test', 'Entreprise Filtres', 'Filtres Test');
        $alice = (new ProjectClient())->setFullName('Alice Martin')->setCompany($company);
        $bob = (new ProjectClient())->setFullName('Bob Durand')->setCompany($company);

        $this->persistAndFlush($alice, $bob);

        foreach (['draft', 'in_progress', 'sent', 'completed'] as $status) {
            $this->entityManager->persist(
                (new Project())
                    ->setName('Chantier '.$status)
                    ->setClient($alice)
                    ->setStatus($status)
            );
        }
        $this->entityManager->persist(
            (new Project())
                ->setName('Chantier Bob')
                ->setClient($bob)
                ->setStatus('draft')
        );

        $kit = (new Kit())
            ->setName('Isolation intérieure')
            ->setLaborTime(0.5)
            ->setUser($user);
        $material = (new Material())
            ->setName('Laine de verre')
            ->setUnit('m²')
            ->setUnitPrice('8.00')
            ->setUser($user);
        $kitMaterial = (new KitMaterial())
            ->setMaterial($material)
            ->setQuantity(1.0);
        $kit->addKitMaterial($kitMaterial);

        $this->persistAndFlush($kit, $material, $kitMaterial);
        $this->client->loginUser($user);

        $this->client->request('GET', '/clients?q=alice');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.client-card', 'Alice Martin');
        self::assertSelectorTextNotContains('.client-card', 'Bob Durand');

        $this->client->request('GET', '/kits?q=verre');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.kit-card', 'Isolation intérieure');
        self::assertSelectorTextContains('.kit-material-list', 'Laine de verre');

        $this->client->request('GET', '/chantiers?status=sent&q=alice');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.project-list', 'Chantier sent');
        self::assertSelectorTextNotContains('.project-list', 'Chantier completed');

        foreach (['draft', 'in_progress', 'sent', 'completed'] as $status) {
            $this->client->request('GET', '/chantiers?status='.$status.'&q=alice');
            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('.project-list', 'Chantier '.$status);
            self::assertSelectorTextNotContains('.project-list', 'Chantier Bob');
        }

        $this->client->request('GET', '/chantiers?status=all');
        self::assertResponseIsSuccessful();
        self::assertCount(5, $this->client->getCrawler()->filter('.project-row'));
    }

    public function testClientAndProjectListsArePaginated(): void
    {
        [$company, $user] = $this->createArtisan('pagination@example.test', 'Entreprise Pagination', 'Pagination Test');
        for ($index = 1; $index <= 21; ++$index) {
            $client = (new ProjectClient())
                ->setFullName(sprintf('Client %02d', $index))
                ->setCompany($company);
            $project = (new Project())
                ->setName(sprintf('Projet %02d', $index))
                ->setClient($client);
            $this->persistAndFlush($client, $project);
        }

        $this->client->loginUser($user);

        $this->client->request('GET', '/clients?q=client&page=2');
        self::assertResponseIsSuccessful();
        self::assertCount(1, $this->client->getCrawler()->filter('.client-card'));
        self::assertSelectorTextContains('.client-card', 'Client 21');
        self::assertSelectorTextContains('.pagination', '2 / 2');

        $this->client->request('GET', '/chantiers?status=all&page=2');
        self::assertResponseIsSuccessful();
        self::assertCount(1, $this->client->getCrawler()->filter('.project-row'));
        self::assertSelectorTextContains('.project-row', 'Projet 01');
        self::assertSelectorTextContains('.pagination', '2 / 2');
    }

    public function testImperialMeasurementInputIsStoredInMetricAndDisplayedInImperial(): void
    {
        [$company, $user] = $this->createArtisan('imperial@example.test', 'Empresa de prueba', 'Medición');
        $user->setLocale('es')->setUnitSystem('imperial');

        $projectClient = (new ProjectClient())->setFullName('Cliente de prueba')->setCompany($company);
        $project = (new Project())->setName('Obra imperial')->setClient($projectClient);
        $zone = (new Zone())->setName('Sala');
        $project->addZone($zone);

        $this->persistAndFlush($projectClient, $project, $zone);
        $this->client->loginUser($user);

        $this->client->request('GET', sprintf('/chantiers/%d/cotes', $project->getId()));
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('label[for="measurement_width"]', 'Ancho (ft)');

        $this->client->submitForm('Guardar medición', [
            'measurement[name]' => 'Pared de prueba',
            'measurement[wallType]' => 'mur_cloison',
            'measurement[supportCondition]' => 'bon',
            'measurement[surfaceCategory]' => Measurement::CATEGORY_VERTICAL,
            'measurement[width]' => '10',
            'measurement[height]' => '10',
            'measurement[specificities]' => '',
        ]);
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.measurement-list', '100,00 sq ft');

        $this->entityManager->clear();
        $measurement = $this->entityManager->getRepository(Measurement::class)->findOneBy(['name' => 'Pared de prueba']);
        self::assertInstanceOf(Measurement::class, $measurement);
        self::assertEqualsWithDelta(3.048, $measurement->getWidth(), 0.0001);
        self::assertEqualsWithDelta(3.048, $measurement->getHeight(), 0.0001);
        self::assertEqualsWithDelta(9.2903, $measurement->getCalculatedArea(), 0.0001);
    }

    public function testMeasurementModesExteriorChoicesAndValidationBounds(): void
    {
        [$company, $user] = $this->createArtisan('modes@example.test', 'Entreprise Modes', 'Modes Test');
        $projectClient = (new ProjectClient())->setFullName('Client Modes')->setCompany($company);
        $project = (new Project())->setName('Chantier Modes')->setClient($projectClient);

        $interiorZone = (new Zone())->setName('Salon');
        $exteriorZone = (new Zone())->setName('Terrasse')->setIsExterior(true);
        $project->addZone($interiorZone);
        $project->addZone($exteriorZone);

        $this->persistAndFlush($projectClient, $project, $interiorZone, $exteriorZone);
        $this->client->loginUser($user);

        // 1. Zone intérieure : mode linéaire (plinthes)
        $this->client->request('GET', sprintf('/chantiers/%d/cotes?zone=%d', $project->getId(), $interiorZone->getId()));
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('select[name="measurement[wallType]"] option[value="mur_cloison"]');
        self::assertSelectorNotExists('select[name="measurement[wallType]"] option[value="terrasse"]');

        $this->client->submitForm('Enregistrer la cote', [
            'measurement[name]' => 'Plinthes salon',
            'measurement[wallType]' => 'plinthes',
            'measurement[supportCondition]' => 'neuf',
            'measurement[surfaceCategory]' => Measurement::CATEGORY_LINEAR,
            'measurement[length]' => '14.5',
        ]);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $linearMeasurement = $this->entityManager->getRepository(Measurement::class)->findOneBy(['name' => 'Plinthes salon']);
        self::assertInstanceOf(Measurement::class, $linearMeasurement);
        self::assertEqualsWithDelta(14.5, $linearMeasurement->getCalculatedArea(), 0.001);

        // 2. Zone extérieure : bascule sur les ouvrages extérieurs + mode horizontal
        $this->client->request('GET', sprintf('/chantiers/%d/cotes?zone=%d', $project->getId(), $exteriorZone->getId()));
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('select[name="measurement[wallType]"] option[value="terrasse"]');
        self::assertSelectorNotExists('select[name="measurement[wallType]"] option[value="mur_cloison"]');

        $this->client->submitForm('Enregistrer la cote', [
            'measurement[name]' => 'Dalle terrasse',
            'measurement[wallType]' => 'terrasse',
            'measurement[supportCondition]' => 'a_preparer',
            'measurement[surfaceCategory]' => Measurement::CATEGORY_HORIZONTAL,
            'measurement[length]' => '6',
            'measurement[width]' => '4.5',
        ]);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $horizontalMeasurement = $this->entityManager->getRepository(Measurement::class)->findOneBy(['name' => 'Dalle terrasse']);
        self::assertInstanceOf(Measurement::class, $horizontalMeasurement);
        self::assertEqualsWithDelta(27.0, $horizontalMeasurement->getCalculatedArea(), 0.001);

        // 3. Rejet d'une surface <= 0 et d'une surface > 9999.9
        $this->client->request('GET', sprintf('/chantiers/%d/cotes?zone=%d', $project->getId(), $exteriorZone->getId()));
        $this->client->submitForm('Enregistrer la cote', [
            'measurement[name]' => 'Cote nulle',
            'measurement[wallType]' => 'terrasse',
            'measurement[supportCondition]' => 'bon',
            'measurement[surfaceCategory]' => Measurement::CATEGORY_HORIZONTAL,
            'measurement[length]' => '0',
            'measurement[width]' => '5',
        ]);
        self::assertResponseIsSuccessful();
        self::assertNull($this->entityManager->getRepository(Measurement::class)->findOneBy(['name' => 'Cote nulle']));

        $this->client->submitForm('Enregistrer la cote', [
            'measurement[name]' => 'Cote hors norme',
            'measurement[wallType]' => 'terrasse',
            'measurement[supportCondition]' => 'bon',
            'measurement[surfaceCategory]' => Measurement::CATEGORY_HORIZONTAL,
            'measurement[length]' => '200',
            'measurement[width]' => '100',
        ]);
        self::assertResponseIsSuccessful();
        self::assertNull($this->entityManager->getRepository(Measurement::class)->findOneBy(['name' => 'Cote hors norme']));
    }

    public function testMeasurementRejectsNonNumericDimensions(): void
    {
        [$company, $user] = $this->createArtisan('invalid-measurement@example.test', 'Entreprise Mesure', 'Mesure Test');
        $projectClient = (new ProjectClient())->setFullName('Client Mesure')->setCompany($company);
        $project = (new Project())->setName('Chantier Mesure')->setClient($projectClient);
        $zone = (new Zone())->setName('Salon');
        $project->addZone($zone);
        $this->persistAndFlush($projectClient, $project, $zone);
        $this->client->loginUser($user);

        $this->client->request('GET', sprintf('/chantiers/%d/cotes', $project->getId()));
        $token = $this->client->getCrawler()->filter('input[name="measurement[_token]"]')->attr('value');
        $this->client->request('POST', sprintf('/chantiers/%d/cotes/nouvelle', $project->getId()), [
            'measurement' => [
                'name' => 'Cote invalide',
                'wallType' => 'mur_cloison',
                'supportCondition' => 'bon',
                'surfaceCategory' => Measurement::CATEGORY_VERTICAL,
                'width' => 'pas-un-nombre',
                'height' => '3',
                'specificities' => '',
                '_token' => $token,
            ],
        ]);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#measurement_width[aria-invalid="true"]');
        self::assertNull($this->entityManager->getRepository(Measurement::class)->findOneBy(['name' => 'Cote invalide']));
    }

    public function testMeasurementPhotoChoicesAreLimitedToTheProject(): void
    {
        [$company, $user] = $this->createArtisan('photos@example.test', 'Entreprise Photos', 'Photos Test');
        $projectClient = (new ProjectClient())->setFullName('Client Photos')->setCompany($company);
        $project = (new Project())->setName('Chantier Photos')->setClient($projectClient);
        $otherProject = (new Project())->setName('Autre chantier')->setClient($projectClient);
        $zone = (new Zone())->setName('Séjour');
        $project->addZone($zone);

        $projectPhoto = (new Photo())->setFilePath('/uploads/photos/project.png');
        $otherPhoto = (new Photo())->setFilePath('/uploads/photos/other.png');
        $project->addPhoto($projectPhoto);
        $otherProject->addPhoto($otherPhoto);

        $this->persistAndFlush($projectClient, $project, $otherProject, $zone, $projectPhoto, $otherPhoto);
        $this->client->loginUser($user);

        $this->client->request('GET', sprintf('/chantiers/%d/cotes', $project->getId()));
        self::assertResponseIsSuccessful();
        self::assertSelectorExists(sprintf('select[name="measurement[photo]"] option[value="%d"]', $projectPhoto->getId()));
        self::assertSelectorNotExists(sprintf('select[name="measurement[photo]"] option[value="%d"]', $otherPhoto->getId()));

        $formData = [
            'measurement[name]' => 'Cote test',
            'measurement[wallType]' => 'mur_cloison',
            'measurement[supportCondition]' => 'bon',
            'measurement[surfaceCategory]' => Measurement::CATEGORY_VERTICAL,
            'measurement[width]' => '4',
            'measurement[height]' => '3',
            'measurement[specificities]' => '',
        ];
        $token = $this->client->getCrawler()->filter('input[name="measurement[_token]"]')->attr('value');
        $this->client->request('POST', sprintf('/chantiers/%d/cotes/nouvelle', $project->getId()), [
            'measurement' => [
                'name' => 'Cote test',
                'wallType' => 'mur_cloison',
                'supportCondition' => 'bon',
                'surfaceCategory' => Measurement::CATEGORY_VERTICAL,
                'width' => '4',
                'height' => '3',
                'specificities' => '',
                'photo' => (string) $otherPhoto->getId(),
                '_token' => $token,
            ],
        ]);
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#measurement_photo[aria-invalid="true"]');
        self::assertNull($this->entityManager->getRepository(Measurement::class)->findOneBy(['name' => 'Cote test']));

        $this->client->request('GET', sprintf('/chantiers/%d/cotes', $project->getId()));
        $this->client->submitForm('Enregistrer la cote', $formData + [
            'measurement[photo]' => (string) $projectPhoto->getId(),
        ]);
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        $measurement = $this->entityManager->getRepository(Measurement::class)->findOneBy(['name' => 'Cote test']);
        self::assertInstanceOf(Measurement::class, $measurement);
        self::assertSame($projectPhoto->getId(), $measurement->getPhoto()?->getId());
    }

    public function testProjectDeletionCascadeAndCrossCompanyIsolation(): void
    {
        [$companyA, $artisanA] = $this->createArtisan('artisan-a@example.test', 'Entreprise Alpha', 'Artisan Alpha', '1 rue Alpha', '11111111111111');
        [, $artisanB] = $this->createArtisan('artisan-b@example.test', 'Entreprise Beta', 'Artisan Beta', '2 rue Beta', '22222222222222');

        $clientA = (new ProjectClient())->setFullName('Client Alpha')->setCompany($companyA);
        $projectA = (new Project())->setName('Chantier confidentiel')->setClient($clientA);
        $photoA = (new Photo())->setFilePath('photo-confidentielle.png');
        $projectA->addPhoto($photoA);
        $zoneA = (new Zone())->setName('Cuisine');
        $measurementA = (new Measurement())
            ->setName('Mur cuisine')
            ->setWallType('mur_cloison')
            ->setSupportCondition('bon')
            ->setSurfaceCategory(Measurement::CATEGORY_VERTICAL)
            ->setWidth(3.0)
            ->setHeight(2.5);
        $measurementA->computeArea();

        $zoneA->addMeasurement($measurementA);
        $projectA->addZone($zoneA);
        $this->persistAndFlush($clientA, $projectA, $photoA, $zoneA, $measurementA);

        $this->client->loginUser($artisanB);
        $this->client->request('GET', sprintf('/chantiers/%d', $projectA->getId()));
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', sprintf('/chantiers/%d/cotes', $projectA->getId()));
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', sprintf('/chantiers/%d/cotes/%d/supprimer', $projectA->getId(), $measurementA->getId()));
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', sprintf('/chantiers/%d/zones/%d/supprimer', $projectA->getId(), $zoneA->getId()));
        self::assertResponseStatusCodeSame(403);

        $this->client->request('GET', sprintf('/chantiers/%d/photos/%d', $projectA->getId(), $photoA->getId()));
        self::assertResponseStatusCodeSame(403);

        $this->client->request('POST', sprintf('/chantiers/%d/photos/%d/supprimer', $projectA->getId(), $photoA->getId()));
        self::assertResponseStatusCodeSame(403);

        $this->client->loginUser($artisanA);
        $crawler = $this->client->request('GET', sprintf('/chantiers/%d/cotes', $projectA->getId()));
        self::assertResponseIsSuccessful();

        $deleteMeasurementForm = $crawler->filter(sprintf('form[action="/chantiers/%d/cotes/%d/supprimer"]', $projectA->getId(), $measurementA->getId()))->form();
        $this->client->submit($deleteMeasurementForm);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertNull($this->entityManager->getRepository(Measurement::class)->find($measurementA->getId()));

        $crawler = $this->client->request('GET', sprintf('/chantiers/%d', $projectA->getId()));
        $deleteZoneForm = $crawler->filter(sprintf('form[action="/chantiers/%d/zones/%d/supprimer"]', $projectA->getId(), $zoneA->getId()))->form();
        $this->client->submit($deleteZoneForm);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertNull($this->entityManager->getRepository(Zone::class)->find($zoneA->getId()));
    }

    public function testArtisanCanManageAProjectFromRegistrationToMeasurements(): void
    {
        $this->client->request('GET', '/register');

        $this->client->submitForm('Créer mon compte →', [
            'registration_form[name]' => 'Camille Artisan',
            'registration_form[email]' => 'camille@example.test',
            'registration_form[companyName]' => 'Entreprise Test',
            'registration_form[siret]' => '12345678901234',
            'registration_form[plainPassword]' => 'motdepasse',
            'registration_form[agreeTerms]' => '1',
        ]);
        $this->client->followRedirect();
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Mes chantiers');

        $this->client->request('GET', '/logout');
        self::assertResponseRedirects('/login');

        $this->client->request('GET', '/login');
        $this->client->submitForm('Se connecter', [
            '_username' => 'camille@example.test',
            '_password' => 'motdepasse',
        ]);
        $this->client->followRedirect();
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/profil');
        $this->client->submitForm('Enregistrer', [
            'profile_form[name]' => 'Camille Artisan',
            'profile_form[email]' => 'camille@example.test',
            'profile_form[companyName]' => 'Entreprise Test',
            'profile_form[companySiret]' => '12345678901234',
            'profile_form[companyAddress]' => '10 rue des Artisans, Paris',
        ]);
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.flash-success', 'Votre profil a bien été mis à jour.');

        $this->client->request('GET', '/clients/nouveau');
        $this->client->submitForm('Enregistrer le client', [
            'client[fullName]' => 'Alexandre Client',
            'client[address]' => '12 rue du Chantier, Paris',
            'client[phone]' => '0102030405',
            'client[email]' => 'alexandre@example.test',
        ]);
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Mes clients');
        self::assertSelectorTextContains('.client-card', 'Alexandre Client');

        $crawler = $this->client->request('GET', '/chantiers/nouveau');
        $clientId = $crawler->filter('select[name="project[client]"] option')->first()->attr('value');
        self::assertNotNull($clientId);

        $this->client->submitForm('Créer le chantier', [
            'project[name]' => 'Rénovation du séjour',
            'project[client]' => $clientId,
        ]);
        $crawler = $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.project-list', 'Rénovation du séjour');
        self::assertSelectorTextContains('.project-status', 'Brouillon');

        $projectPath = $crawler->filter('.project-row')->first()->attr('href');
        self::assertNotNull($projectPath);
        self::assertMatchesRegularExpression('~^/chantiers/\d+$~', $projectPath);
        $projectId = (int) substr($projectPath, strlen('/chantiers/'));

        $this->client->request('GET', $projectPath);
        $this->client->submitForm('Ajouter la zone', [
            'zone[name]' => 'Séjour',
        ]);
        $this->client->followRedirect();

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

            $crawler = $this->client->request('GET', $projectPath);
            $form = $crawler->filter('form.photo-upload-form')->form();
            $form['photo_upload[file]']->upload(new UploadedFile(
                $temporaryImage,
                'chantier.png',
                'image/png',
                UPLOAD_ERR_OK,
                true,
            ));
            $this->client->submit($form);
            $this->client->followRedirect();

            self::assertResponseIsSuccessful();
            self::assertSelectorExists('.photo-gallery img');
            $photoUrl = $this->client->getCrawler()->filter('.photo-gallery img')->attr('src');
            self::assertNotNull($photoUrl);
            $this->client->request('GET', $photoUrl);
            self::assertResponseIsSuccessful();
            $photo = $this->entityManager->getRepository(Photo::class)->find((int) basename($photoUrl));
            self::assertInstanceOf(Photo::class, $photo);
            $photosDirectory = (string) $this->client->getContainer()->getParameter('photos_directory');
            $storedPhoto = rtrim($photosDirectory, '/').'/'.basename((string) $photo->getFilePath());
            self::assertFileExists($storedPhoto);
            self::assertNotSame($imageContents, file_get_contents($storedPhoto));
        } finally {
            if (null !== $storedPhoto && is_file($storedPhoto) && !unlink($storedPhoto)) {
                throw new \RuntimeException(sprintf('Unable to remove test upload "%s".', $storedPhoto));
            }

            if (is_file($temporaryImage) && !unlink($temporaryImage)) {
                throw new \RuntimeException(sprintf('Unable to remove temporary image "%s".', $temporaryImage));
            }
        }

        $this->client->request('GET', sprintf('/chantiers/%d/cotes', $projectId));

        $this->client->submitForm('Enregistrer la cote', [
            'measurement[name]' => 'Mur principal',
            'measurement[wallType]' => 'mur_cloison',
            'measurement[supportCondition]' => 'bon',
            'measurement[surfaceCategory]' => Measurement::CATEGORY_VERTICAL,
            'measurement[width]' => '4',
            'measurement[height]' => '3',
            'measurement[specificities]' => '',
        ]);
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.measurement-list', 'Mur principal');
        self::assertSelectorTextContains('.measurement-list', '12,00 m²');

        $this->client->request('GET', $projectPath);
        $this->client->submitForm('Enregistrer', ['status' => 'completed']);
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.project-current-status', 'Terminé');

        $this->client->request('GET', '/chantiers');
        self::assertSelectorTextContains('.empty-state', 'Aucun chantier en cours');

        $this->client->request('GET', '/chantiers?show_completed=1');
        self::assertSelectorTextContains('.project-list', 'Rénovation du séjour');
    }
}
