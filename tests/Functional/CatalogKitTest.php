<?php

namespace App\Tests\Functional;

use App\Entity\Kit;
use App\Entity\KitMaterial;
use App\Entity\Material;
use App\Entity\Measurement;
use App\Entity\User;
use App\Tests\AbstractWebTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class CatalogKitTest extends AbstractWebTestCase
{
    public function testAuthenticatedArtisanCanViewKitComposition(): void
    {
        [$company, $user] = $this->createArtisan('kits@example.test', 'Entreprise Kits', 'Kit Test');
        $company->setHourlyRate(40.0);

        $kit = (new Kit())
            ->setName('Enduit de finition')
            ->setLaborTime(0.5)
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

        $this->persistAndFlush($kit, $material, $kitMaterial);

        $this->client->loginUser($user);
        $this->client->request('GET', '/kits');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', "Kits d'ouvrages");
        self::assertSelectorTextContains('.kit-card', 'Enduit de finition');
        self::assertSelectorTextContains('.kit-material-list', 'Enduit (kg)');
        self::assertSelectorTextContains('.kit-material-list', '5');
        self::assertSelectorTextContains('.kit-cost-materials', '12,50');
        self::assertSelectorTextContains('.kit-cost-labor', '20,00');
        self::assertSelectorTextContains('.kit-cost-total', '32,50');
        self::assertSelectorExists('.sidebar-link[href="/kits"].is-active');
    }

    public function testKitAndMaterialListsArePaginatedIndependently(): void
    {
        [, $user] = $this->createArtisan('catalog-pagination@example.test', 'Entreprise Pagination', 'Pagination Test');
        for ($index = 1; $index <= 21; ++$index) {
            $kit = (new Kit())
                ->setName(sprintf('Kit %02d', $index))
                ->setLaborTime(0.5)
                ->setUser($user);
            $material = (new Material())
                ->setName(sprintf('Matériau %02d', $index))
                ->setUnit('kg')
                ->setUnitPrice('2.50')
                ->setUser($user);
            $this->persistAndFlush($kit, $material);
        }

        $this->client->loginUser($user);
        $this->client->request('GET', '/kits?kitsPage=2&materialsPage=2');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $this->client->getCrawler()->filter('.kit-card'));
        self::assertSelectorTextContains('.kit-card', 'Kit 21');
        self::assertCount(1, $this->client->getCrawler()->filter('.artisan-materials .client-card'));
        self::assertSelectorTextContains('.artisan-materials', 'Matériau 21');
        self::assertCount(2, $this->client->getCrawler()->filter('.pagination'));
    }

    public function testKitCalculatesMaterialAndLaborForAreaMeasurementsButRejectsLinearOnes(): void
    {
        [, $user] = $this->createArtisan('calculation@example.test', 'Entreprise Calcul', 'Calcul Test');
        $kit = (new Kit())
            ->setName('Isolation')
            ->setLaborTime(0.5)
            ->setUser($user);
        $material = (new Material())
            ->setName('Laine')
            ->setUnit('kg')
            ->setUnitPrice('2.5')
            ->setUser($user);
        $kit->addKitMaterial((new KitMaterial())->setMaterial($material)->setQuantity(5.0));

        $areaMeasurement = (new Measurement())
            ->setSurfaceCategory(Measurement::CATEGORY_HORIZONTAL)
            ->setLength(4.0)
            ->setWidth(3.0);
        $calculation = $kit->calculateForMeasurement($areaMeasurement, 40.0);

        self::assertSame(12.0, $calculation['area']);
        self::assertSame(60.0, $calculation['materials'][0]['quantity']);
        self::assertSame(150.0, $calculation['material_total']);
        self::assertSame(6.0, $calculation['labor_hours']);
        self::assertSame(240.0, $calculation['labor_total']);
        self::assertSame(390.0, $calculation['total']);

        $linearMeasurement = (new Measurement())
            ->setSurfaceCategory(Measurement::CATEGORY_LINEAR)
            ->setLength(4.0);

        $this->expectException(\InvalidArgumentException::class);
        $kit->calculateForMeasurement($linearMeasurement, 40.0);
    }

    public function testKitAndMaterialCostsAreDisplayedInTheUsersImperialUnits(): void
    {
        [$company, $user] = $this->createArtisan('imperial-kits@example.test', 'Entreprise Impériale', 'Artisan Impérial');
        $company->setHourlyRate(40.0);
        $user->setUnitSystem('imperial');

        $kit = (new Kit())
            ->setName('Revêtement')
            ->setLaborTime(0.5)
            ->setUser($user);
        $material = (new Material())
            ->setName('Panneau')
            ->setUnit('area')
            ->setUnitPrice('10.0')
            ->setUser($user);
        $kit->addKitMaterial((new KitMaterial())->setMaterial($material)->setQuantity(1.0));
        $this->persistAndFlush($kit, $material, ...$kit->getKitMaterials()->toArray());

        $this->client->loginUser($user);
        $this->client->request('GET', '/kits');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.artisan-materials', '0,93');
        self::assertSelectorTextContains('.kit-cost-materials', '0,93');
        self::assertSelectorTextContains('.kit-cost-labor', '1,86');
        self::assertSelectorTextContains('.kit-cost-total', '2,79');
    }

    public function testEachArtisanCanCreatePrivateKitsMaterialsAndComposeKit(): void
    {
        [$company, $user] = $this->createArtisan('catalog-a@example.test', 'Entreprise A', 'Artisan A');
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

        $this->persistAndFlush($otherUser, $otherMaterial, $otherKit, $otherKitMaterial);
        $this->client->loginUser($user);

        $this->client->request('GET', '/kits');
        self::assertResponseIsSuccessful();
        self::assertCount(0, $this->client->getCrawler()->filter('.kit-card'));
        self::assertSelectorTextNotContains('.artisan-materials', 'Matériau privé B');

        $this->client->request('GET', '/kits?q=priv%C3%A9');
        self::assertResponseIsSuccessful();
        self::assertCount(0, $this->client->getCrawler()->filter('.kit-card'));

        $this->client->request('GET', '/kits/materiaux/nouveau');
        $this->client->submitForm('Créer le matériau', [
            'form[name]' => 'Matériau A',
            'form[unit]' => 'weight',
            'form[unitPrice]' => '5.5',
        ]);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $ownMaterial = $this->entityManager->getRepository(Material::class)->findOneBy(['name' => 'Matériau A']);
        self::assertInstanceOf(Material::class, $ownMaterial);
        self::assertSame($user->getId(), $ownMaterial->getUser()?->getId());

        $this->client->request('GET', '/kits/nouveau');
        $this->client->submitForm('Créer le kit', [
            'form[name]' => 'Kit A',
            'form[laborTime]' => '0.5',
        ]);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $ownKit = $this->entityManager->getRepository(Kit::class)->findOneBy(['name' => 'Kit A']);
        self::assertInstanceOf(Kit::class, $ownKit);
        self::assertSame($user->getId(), $ownKit->getUser()?->getId());

        $this->client->request('GET', sprintf('/kits/%d/composition/nouveau', $ownKit->getId()));
        self::assertResponseIsSuccessful();
        self::assertSelectorExists(sprintf('option[value="%d"]', $ownMaterial->getId()));
        self::assertSelectorNotExists(sprintf('option[value="%d"]', $otherMaterial->getId()));

        $compositionToken = $this->client->getCrawler()->filter('input[name="form[_token]"]')->attr('value');
        $this->client->request('POST', sprintf('/kits/%d/composition/nouveau', $ownKit->getId()), [
            'form' => [
                'material' => (string) $otherMaterial->getId(),
                'quantity' => '2.5',
                '_token' => $compositionToken,
            ],
        ]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('#form_material[aria-invalid="true"]');
        self::assertNull($this->entityManager->getRepository(KitMaterial::class)->findOneBy([
            'kit' => $ownKit,
            'material' => $otherMaterial,
        ]));

        $this->client->request('GET', sprintf('/kits/%d/composition/nouveau', $ownKit->getId()));
        $this->client->submitForm('Ajouter au kit', [
            'form[material]' => (string) $ownMaterial->getId(),
            'form[quantity]' => '2.5',
        ]);
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.kit-card', 'Matériau A');
        self::assertSelectorTextContains('.kit-cost-missing-rate', 'Renseignez un taux horaire');
        $kitMaterial = $this->entityManager->getRepository(KitMaterial::class)->findOneBy([
            'kit' => $ownKit,
            'material' => $ownMaterial,
        ]);
        self::assertInstanceOf(KitMaterial::class, $kitMaterial);
        self::assertSame(2.5, $kitMaterial->getQuantity());

        $this->client->request('GET', sprintf('/kits/%d/composition/nouveau', $otherKit->getId()));
        self::assertResponseStatusCodeSame(403);

        $this->client->loginUser($otherUser);
        $this->client->request('GET', '/kits');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.kit-card', 'Kit privé B');
        self::assertSelectorTextContains('.kit-material-list', 'Matériau privé B');
        self::assertSelectorTextNotContains('.kit-card', 'Kit A');
    }

    public function testKitMaterialCannotReferenceAnotherArtisansMaterial(): void
    {
        [, $kitOwner] = $this->createArtisan(
            'kit-owner@example.test',
            'Entreprise Kit',
            'Artisan Kit',
            siret: '11111111111111',
        );
        [, $materialOwner] = $this->createArtisan(
            'material-owner@example.test',
            'Entreprise Matériau',
            'Artisan Matériau',
            siret: '22222222222222',
        );

        $kit = (new Kit())
            ->setName('Kit privé')
            ->setLaborTime(0.5)
            ->setUser($kitOwner);
        $material = (new Material())
            ->setName('Matériau privé')
            ->setUnit('kg')
            ->setUnitPrice('2.5')
            ->setUser($materialOwner);
        $kitMaterial = (new KitMaterial())
            ->setMaterial($material)
            ->setQuantity(1.0);
        $kit->addKitMaterial($kitMaterial);
        $this->persistAndFlush($kit, $material, $kitMaterial);

        self::assertFalse($kit->hasValidMaterialOwnership());
        $validator = $this->client->getContainer()->get(ValidatorInterface::class);
        $violations = $validator->validate($kitMaterial);

        self::assertCount(1, $violations);
        self::assertSame('material', $violations[0]->getPropertyPath());
    }
}
