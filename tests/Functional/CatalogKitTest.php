<?php

namespace App\Tests\Functional;

use App\Entity\Kit;
use App\Entity\KitMaterial;
use App\Entity\Material;
use App\Entity\User;
use App\Tests\AbstractWebTestCase;

final class CatalogKitTest extends AbstractWebTestCase
{
    public function testAuthenticatedArtisanCanViewKitComposition(): void
    {
        [, $user] = $this->createArtisan('kits@example.test', 'Entreprise Kits', 'Kit Test');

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

        $this->persistAndFlush($kit, $material, $kitMaterial);

        $this->client->loginUser($user);
        $this->client->request('GET', '/kits');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', "Kits d'ouvrages");
        self::assertSelectorTextContains('.kit-card', 'Enduit de finition');
        self::assertSelectorTextContains('.kit-material-list', 'Enduit (kg)');
        self::assertSelectorTextContains('.kit-material-list', '5');
        self::assertSelectorExists('.sidebar-link[href="/kits"].is-active');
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
        $kitMaterial = $this->entityManager->getRepository(KitMaterial::class)->findOneBy([
            'kit' => $ownKit,
            'material' => $ownMaterial,
        ]);
        self::assertInstanceOf(KitMaterial::class, $kitMaterial);
        self::assertSame(2.5, $kitMaterial->getQuantity());

        $this->client->request('GET', sprintf('/kits/%d/composition/nouveau', $otherKit->getId()));
        self::assertResponseStatusCodeSame(404);

        $this->client->loginUser($otherUser);
        $this->client->request('GET', '/kits');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.kit-card', 'Kit privé B');
        self::assertSelectorTextContains('.kit-material-list', 'Matériau privé B');
        self::assertSelectorTextNotContains('.kit-card', 'Kit A');
    }
}