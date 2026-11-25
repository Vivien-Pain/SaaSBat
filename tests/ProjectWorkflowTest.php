<?php

namespace App\Tests;

use App\Entity\Kit;
use App\Entity\KitMaterial;
use App\Entity\Material;
use App\Entity\Client as ProjectClient;
use App\Entity\Company;
use App\Entity\Measurement;
use App\Entity\Photo;
use App\Entity\Project;
use App\Entity\User;
use App\Entity\Zone;
use App\Service\UnitCatalog;
use App\Twig\LocalizationExtension;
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

    public function testUnitConversionsAndLegacyUnits(): void
    {
        self::assertEqualsWithDelta(10.76391, UnitCatalog::convert(1, 'area', 'metric', 'imperial'), 0.00001);
        self::assertEqualsWithDelta(1.02408, UnitCatalog::convertRatePerArea(5, 'kg', 'metric', 'imperial'), 0.0001);
        $imperialQuantity = UnitCatalog::convert(1, 'area', 'metric', 'imperial');
        $imperialPrice = UnitCatalog::convertUnitPrice(10, 'area', 'metric', 'imperial');
        self::assertEqualsWithDelta(10, $imperialQuantity * $imperialPrice, 0.00001);
        self::assertSame('area', UnitCatalog::normalize('m²'));
        self::assertSame('lb', UnitCatalog::symbol('weight', 'imperial'));

        $extension = new LocalizationExtension();
        self::assertSame('1,234.50', $extension->localizedNumber(1234.5, 'en', 2));
        self::assertSame('1.234,50', $extension->localizedNumber(1234.5, 'es', 2));
        self::assertStringContainsString('€', $extension->localizedCurrency(1234.5, 'fr'));
    }

    public function testAnonymousVisitorsMustAuthenticateForPrivatePages(): void
    {
        $client = $this->client;

        foreach (['/chantiers', '/clients', '/kits', '/profil'] as $path) {
            $client->request('GET', $path);

            self::assertResponseRedirects('/login');
        }

        $client->request('GET', '/admin');

        self::assertResponseRedirects('/admin/login');
    }

    public function testAuthenticatedArtisanCanViewKitComposition(): void
    {
        $client = $this->client;
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $company = (new Company())
            ->setName('Entreprise Kits')
            ->setSiret('12345678901234');
        $user = (new User())
            ->setEmail('kits@example.test')
            ->setPassword('unused-password')
            ->setName('Kit Test')
            ->setCompany($company);
        $kit = (new Kit())
            ->setName('Enduit de finition')
            ->setLaborTime(0.25)
            ->setUser($user);
        $material = (new Material())
            ->setName('Enduit')
            ->setUnit('kg')
            ->setUnitPrice('2.50')
            ->setUser($user);
        $kitMaterial = (new KitMaterial())
            ->setMaterial($material)
            ->setQuantity(5.0);
        $kit->addKitMaterial($kitMaterial);

        $entityManager->persist($company);
        $entityManager->persist($user);
        $entityManager->persist($kit);
        $entityManager->persist($material);
        $entityManager->persist($kitMaterial);
        $entityManager->flush();

        $client->loginUser($user);
        $client->request('GET', '/kits');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', "Kits d'ouvrages");
        self::assertSelectorTextContains('.kit-card', 'Enduit de finition');
        self::assertSelectorTextContains('.kit-material-list', 'Enduit (kg)');
        self::assertSelectorTextContains('.kit-material-list', '5');
        self::assertSelectorExists('.sidebar-link[href="/kits"].is-active');
    }

    public function testEachArtisanCanCreatePrivateKitsMaterialsAndComposeKit(): void
    {
        $client = $this->client;
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $company = (new Company())
            ->setName('Entreprise A')
            ->setSiret('12345678901234');
        $user = (new User())
            ->setEmail('catalog-a@example.test')
            ->setPassword('unused-password')
            ->setName('Artisan A')
            ->setCompany($company);
        $otherUser = (new User())
            ->setEmail('catalog-b@example.test')
            ->setPassword('unused-password')
            ->setName('Artisan B')
            ->setCompany($company);
        $otherMaterial = (new Material())
            ->setName('Matériau privé B')
            ->setUnit('kg')
            ->setUnitPrice('3.0')
            ->setUser($otherUser);
        $otherKit = (new Kit())
            ->setName('Kit privé B')
            ->setLaborTime(0.5)
            ->setUser($otherUser);
        $otherKitMaterial = (new KitMaterial())
            ->setMaterial($otherMaterial)
            ->setQuantity(1.0);
        $otherKit->addKitMaterial($otherKitMaterial);
        foreach ([
            $company,
            $user,
            $otherUser,
            $otherMaterial,
            $otherKit,
            $otherKitMaterial,
        ] as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->flush();
        $client->loginUser($user);

        $client->request('GET', '/kits');
        self::assertResponseIsSuccessful();
        self::assertCount(0, $client->getCrawler()->filter('.kit-card'));
        self::assertSelectorTextNotContains('.artisan-materials', 'Matériau privé B');

        $client->request('GET', '/kits?q=priv%C3%A9');
        self::assertResponseIsSuccessful();
        self::assertCount(0, $client->getCrawler()->filter('.kit-card'));

        $client->request('GET', '/kits/materiaux/nouveau');
        $client->submitForm('Créer le matériau', [
            'form[name]' => 'Matériau A',
            'form[unit]' => 'weight',
            'form[unitPrice]' => '5.5',
        ]);
        $client->followRedirect();
        self::assertResponseIsSuccessful();

        $ownMaterial = $entityManager->getRepository(Material::class)->findOneBy(['name' => 'Matériau A']);
        self::assertInstanceOf(Material::class, $ownMaterial);
        self::assertSame($user->getId(), $ownMaterial->getUser()?->getId());

        $client->request('GET', '/kits/nouveau');
        $client->submitForm('Créer le kit', [
            'form[name]' => 'Kit A',
            'form[laborTime]' => '0.5',
        ]);
        $client->followRedirect();
        self::assertResponseIsSuccessful();

        $ownKit = $entityManager->getRepository(Kit::class)->findOneBy(['name' => 'Kit A']);
        self::assertInstanceOf(Kit::class, $ownKit);
        self::assertSame($user->getId(), $ownKit->getUser()?->getId());

        $client->request('GET', sprintf('/kits/%d/composition/nouveau', $ownKit->getId()));
        self::assertResponseIsSuccessful();
        self::assertSelectorExists(sprintf('option[value="%d"]', $ownMaterial->getId()));
        self::assertSelectorNotExists(sprintf('option[value="%d"]', $otherMaterial->getId()));
        $compositionToken = $client->getCrawler()->filter('input[name="form[_token]"]')->attr('value');
        $client->request('POST', sprintf('/kits/%d/composition/nouveau', $ownKit->getId()), [
            'form' => [
                'material' => (string) $otherMaterial->getId(),
                'quantity' => '2.5',
                '_token' => $compositionToken,
            ],
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('#form_material[aria-invalid="true"]');
        self::assertNull($entityManager->getRepository(KitMaterial::class)->findOneBy([
            'kit' => $ownKit,
            'material' => $otherMaterial,
        ]));

        $client->request('GET', sprintf('/kits/%d/composition/nouveau', $ownKit->getId()));
        $client->submitForm('Ajouter au kit', [
            'form[material]' => (string) $ownMaterial->getId(),
            'form[quantity]' => '2.5',
        ]);
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.kit-card', 'Matériau A');
        $kitMaterial = $entityManager->getRepository(KitMaterial::class)->findOneBy([
            'kit' => $ownKit,
            'material' => $ownMaterial,
        ]);
        self::assertInstanceOf(KitMaterial::class, $kitMaterial);
        self::assertSame(2.5, $kitMaterial->getQuantity());

        $client->request('GET', sprintf('/kits/%d/composition/nouveau', $otherKit->getId()));
        self::assertResponseStatusCodeSame(404);

        $client->loginUser($otherUser);
        $client->request('GET', '/kits');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.kit-card', 'Kit privé B');
        self::assertSelectorTextContains('.kit-material-list', 'Matériau privé B');
        self::assertSelectorTextNotContains('.kit-card', 'Kit A');
    }

    public function testListsCanBeSearchedAndProjectsFilteredByEachStatus(): void
    {
        $client = $this->client;
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $company = (new Company())
            ->setName('Entreprise Filtres')
            ->setSiret('12345678901234');
        $user = (new User())
            ->setEmail('filters@example.test')
            ->setPassword('unused-password')
            ->setName('Filtres Test')
            ->setCompany($company);
        $alice = (new ProjectClient())
            ->setFullName('Alice Martin')
            ->setCompany($company);
        $bob = (new ProjectClient())
            ->setFullName('Bob Durand')
            ->setCompany($company);

        $entityManager->persist($company);
        $entityManager->persist($user);
        $entityManager->persist($alice);
        $entityManager->persist($bob);

        foreach (['draft', 'in_progress', 'sent', 'completed'] as $status) {
            $entityManager->persist(
                (new Project())
                    ->setName('Chantier '.$status)
                    ->setClient($alice)
                    ->setStatus($status),
            );
        }
        $entityManager->persist(
            (new Project())
                ->setName('Chantier Bob')
                ->setClient($bob)
                ->setStatus('draft'),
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
        $entityManager->persist($kit);
        $entityManager->persist($material);
        $entityManager->persist($kitMaterial);
        $entityManager->flush();

        $client->loginUser($user);

        $client->request('GET', '/clients?q=alice');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.client-card', 'Alice Martin');
        self::assertSelectorTextNotContains('.client-card', 'Bob Durand');

        $client->request('GET', '/kits?q=verre');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.kit-card', 'Isolation intérieure');
        self::assertSelectorTextContains('.kit-material-list', 'Laine de verre');

        $client->request('GET', '/chantiers?status=sent&q=alice');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.project-list', 'Chantier sent');
        self::assertSelectorTextNotContains('.project-list', 'Chantier completed');

        foreach (['draft', 'in_progress', 'sent', 'completed'] as $status) {
            $client->request('GET', '/chantiers?status='.$status.'&q=alice');
            self::assertResponseIsSuccessful();
            self::assertSelectorTextContains('.project-list', 'Chantier '.$status);
            self::assertSelectorTextNotContains('.project-list', 'Chantier Bob');
        }

        $client->request('GET', '/chantiers?status=all');
        self::assertResponseIsSuccessful();
        self::assertCount(5, $client->getCrawler()->filter('.project-row'));
    }

    public function testUserCanChooseAndKeepSpanishAsTheirInterfaceLanguage(): void
    {
        $client = $this->client;
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $company = (new Company())
            ->setName('Empresa de prueba')
            ->setSiret('12345678901234')
            ->setAddress('Calle Mayor 1');
        $user = (new User())
            ->setEmail('locale@example.test')
            ->setPassword('unused-password')
            ->setName('Prueba de idioma')
            ->setCompany($company);

        $entityManager->persist($company);
        $entityManager->persist($user);
        $entityManager->flush();
        $client->loginUser($user);

        $client->request('GET', '/profil');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('html[lang="fr"]');
        self::assertCount(3, $client->getCrawler()->filter('select[name="profile_form[locale]"] option'));
        self::assertSelectorExists('select[name="profile_form[locale]"] option[value="fr"]');
        self::assertSelectorExists('select[name="profile_form[locale]"] option[value="en"]');
        self::assertSelectorExists('select[name="profile_form[locale]"] option[value="es"]');

        $profileData = [
            'profile_form[name]' => 'Prueba de idioma',
            'profile_form[email]' => 'locale@example.test',
            'profile_form[companyName]' => 'Empresa de prueba',
            'profile_form[companySiret]' => '12345678901234',
            'profile_form[companyAddress]' => 'Calle Mayor 1',
        ];
        $client->submitForm('Enregistrer', $profileData + ['profile_form[locale]' => 'es']);
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('html[lang="es"]');
        self::assertSelectorTextContains('h1', 'Editar mi perfil');

        $client->request('GET', '/chantiers');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.sidebar-label', 'Obras');
        self::assertSelectorTextContains('.empty-state h2', 'No hay obras en curso');

        $client->request('GET', '/profil');
        $client->submitForm('Guardar', $profileData + ['profile_form[locale]' => 'en']);
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('html[lang="en"]');
        self::assertSelectorTextContains('h1', 'Edit my profile');

        $client->request('GET', '/chantiers');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.sidebar-label', 'Projects');
        self::assertSelectorTextContains('.empty-state h2', 'No active projects');
    }

    public function testLanguageAndUnitSystemPreferencesAreIndependent(): void
    {
        $client = $this->client;
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $company = (new Company())
            ->setName('Preference Company')
            ->setSiret('12345678901234')
            ->setAddress('Main Street 1');
        $user = (new User())
            ->setEmail('preferences@example.test')
            ->setPassword('unused-password')
            ->setName('Preferences Test')
            ->setCompany($company);

        self::assertSame('metric', $user->getUnitSystem());
        $entityManager->persist($company);
        $entityManager->persist($user);
        $entityManager->flush();
        $client->loginUser($user);

        $client->request('GET', '/profil');
        self::assertCount(2, $client->getCrawler()->filter('select[name="profile_form[unitSystem]"] option'));
        $profileData = [
            'profile_form[name]' => 'Preferences Test',
            'profile_form[email]' => 'preferences@example.test',
            'profile_form[companyName]' => 'Preference Company',
            'profile_form[companySiret]' => '12345678901234',
            'profile_form[companyAddress]' => 'Main Street 1',
        ];
        $client->submitForm('Enregistrer', $profileData + [
            'profile_form[locale]' => 'en',
            'profile_form[unitSystem]' => 'metric',
        ]);
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('html[lang="en"]');
        self::assertSelectorExists('select[name="profile_form[unitSystem]"] option[value="metric"][selected]');

        $client->submitForm('Save', $profileData + [
            'profile_form[locale]' => 'es',
            'profile_form[unitSystem]' => 'imperial',
        ]);
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('html[lang="es"]');
        self::assertSelectorExists('select[name="profile_form[unitSystem]"] option[value="imperial"][selected]');
        $entityManager->clear();
        $savedUser = $entityManager->getRepository(User::class)->findOneBy(['email' => 'preferences@example.test']);
        self::assertInstanceOf(User::class, $savedUser);
        self::assertSame('es', $savedUser->getLocale());
        self::assertSame('imperial', $savedUser->getUnitSystem());
    }

    public function testCompanyHourlyRateCanBeSavedFromProfile(): void
    {
        $client = $this->client;
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $company = (new Company())
            ->setName('Entreprise Test')
            ->setSiret('12345678901234')
            ->setAddress('10 rue des Artisans');
        $user = (new User())
            ->setEmail('hourly-rate@example.test')
            ->setPassword('unused-password')
            ->setName('Taux Test')
            ->setCompany($company);

        $entityManager->persist($company);
        $entityManager->persist($user);
        $entityManager->flush();
        $companyId = $company->getId();
        $client->loginUser($user);

        $client->request('GET', '/profil');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="profile_form[companyHourlyRate]"]');
        $client->submitForm('Enregistrer', [
            'profile_form[name]' => 'Taux Test',
            'profile_form[email]' => 'hourly-rate@example.test',
            'profile_form[companyName]' => 'Entreprise Test',
            'profile_form[companySiret]' => '12345678901234',
            'profile_form[companyAddress]' => '10 rue des Artisans',
            'profile_form[companyHourlyRate]' => '42.75',
        ]);
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        $entityManager->clear();
        $savedCompany = $entityManager->getRepository(Company::class)->find($companyId);
        self::assertInstanceOf(Company::class, $savedCompany);
        self::assertEqualsWithDelta(42.75, $savedCompany->getHourlyRate(), 0.001);

        $client->request('GET', '/profil');
        $client->submitForm('Enregistrer', [
            'profile_form[name]' => 'Taux Test',
            'profile_form[email]' => 'hourly-rate@example.test',
            'profile_form[companyName]' => 'Entreprise Test',
            'profile_form[companySiret]' => '12345678901234',
            'profile_form[companyAddress]' => '10 rue des Artisans',
            'profile_form[companyHourlyRate]' => '-1',
        ]);
        self::assertResponseStatusCodeSame(422);

        $entityManager->clear();
        $savedCompany = $entityManager->getRepository(Company::class)->find($companyId);
        self::assertInstanceOf(Company::class, $savedCompany);
        self::assertEqualsWithDelta(42.75, $savedCompany->getHourlyRate(), 0.001);
    }

    public function testImperialMeasurementInputIsStoredInMetricAndDisplayedInImperial(): void
    {
        $client = $this->client;
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $company = (new Company())
            ->setName('Empresa de prueba')
            ->setSiret('12345678901234');
        $user = (new User())
            ->setEmail('imperial@example.test')
            ->setPassword('unused-password')
            ->setName('Medición')
            ->setLocale('es')
            ->setUnitSystem('imperial')
            ->setCompany($company);
        $projectClient = (new ProjectClient())
            ->setFullName('Cliente de prueba')
            ->setCompany($company);
        $project = (new Project())
            ->setName('Obra imperial')
            ->setClient($projectClient);
        $zone = (new Zone())->setName('Sala');
        $project->addZone($zone);

        $entityManager->persist($company);
        $entityManager->persist($user);
        $entityManager->persist($projectClient);
        $entityManager->persist($project);
        $entityManager->persist($zone);
        $entityManager->flush();
        $client->loginUser($user);

        $client->request('GET', sprintf('/chantiers/%d/cotes', $project->getId()));
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('label[for="measurement_width"]', 'Ancho (ft)');

        $client->submitForm('Guardar medición', [
            'measurement[name]' => 'Pared de prueba',
            'measurement[wallType]' => 'interior',
            'measurement[supportCondition]' => 'good',
            'measurement[width]' => '10',
            'measurement[height]' => '10',
            'measurement[specificities]' => '',
        ]);
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.measurement-list', '100,00 sq ft');

        $entityManager->clear();
        $measurement = $entityManager->getRepository(Measurement::class)->findOneBy(['name' => 'Pared de prueba']);
        self::assertInstanceOf(Measurement::class, $measurement);
        self::assertEqualsWithDelta(3.048, $measurement->getWidth(), 0.0001);
        self::assertEqualsWithDelta(3.048, $measurement->getHeight(), 0.0001);
        self::assertEqualsWithDelta(9.2903, $measurement->getCalculatedArea(), 0.0001);
    }

    public function testMeasurementPhotoChoicesAreLimitedToTheProject(): void
    {
        $client = $this->client;
        $entityManager = $client->getContainer()->get(EntityManagerInterface::class);
        $company = (new Company())
            ->setName('Entreprise Photos')
            ->setSiret('12345678901234');
        $user = (new User())
            ->setEmail('photos@example.test')
            ->setPassword('unused-password')
            ->setName('Photos Test')
            ->setCompany($company);
        $projectClient = (new ProjectClient())
            ->setFullName('Client Photos')
            ->setCompany($company);
        $project = (new Project())
            ->setName('Chantier Photos')
            ->setClient($projectClient);
        $otherProject = (new Project())
            ->setName('Autre chantier')
            ->setClient($projectClient);
        $zone = (new Zone())->setName('Séjour');
        $project->addZone($zone);
        $projectPhoto = (new Photo())->setFilePath('/uploads/photos/project.png');
        $otherPhoto = (new Photo())->setFilePath('/uploads/photos/other.png');
        $project->addPhoto($projectPhoto);
        $otherProject->addPhoto($otherPhoto);

        foreach ([$company, $user, $projectClient, $project, $otherProject, $zone, $projectPhoto, $otherPhoto] as $entity) {
            $entityManager->persist($entity);
        }
        $entityManager->flush();
        $client->loginUser($user);

        $client->request('GET', sprintf('/chantiers/%d/cotes', $project->getId()));
        self::assertResponseIsSuccessful();
        self::assertSelectorExists(sprintf('select[name="measurement[photo]"] option[value="%d"]', $projectPhoto->getId()));
        self::assertSelectorNotExists(sprintf('select[name="measurement[photo]"] option[value="%d"]', $otherPhoto->getId()));

        $formData = [
            'measurement[name]' => 'Cote test',
            'measurement[wallType]' => 'interior',
            'measurement[supportCondition]' => 'good',
            'measurement[width]' => '4',
            'measurement[height]' => '3',
            'measurement[specificities]' => '',
        ];
        $token = $client->getCrawler()->filter('input[name="measurement[_token]"]')->attr('value');
        $client->request('POST', sprintf('/chantiers/%d/cotes/nouvelle', $project->getId()), [
            'measurement' => [
                'name' => 'Cote test',
                'wallType' => 'interior',
                'supportCondition' => 'good',
                'width' => '4',
                'height' => '3',
                'specificities' => '',
                'photo' => (string) $otherPhoto->getId(),
                '_token' => $token,
            ],
        ]);
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#measurement_photo[aria-invalid="true"]');
        self::assertNull($entityManager->getRepository(Measurement::class)->findOneBy(['name' => 'Cote test']));

        $client->request('GET', sprintf('/chantiers/%d/cotes', $project->getId()));
        $client->submitForm('Enregistrer la cote', $formData + [
            'measurement[photo]' => (string) $projectPhoto->getId(),
        ]);
        $client->followRedirect();

        self::assertResponseIsSuccessful();
        $measurement = $entityManager->getRepository(Measurement::class)->findOneBy(['name' => 'Cote test']);
        self::assertInstanceOf(Measurement::class, $measurement);
        self::assertSame($projectPhoto->getId(), $measurement->getPhoto()?->getId());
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
