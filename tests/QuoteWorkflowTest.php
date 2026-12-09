<?php

namespace App\Tests;

use App\Entity\Client as ProjectClient;
use App\Entity\Company;
use App\Entity\Kit;
use App\Entity\KitMaterial;
use App\Entity\Material;
use App\Entity\Measurement;
use App\Entity\Project;
use App\Entity\Quote;
use App\Entity\QuoteLine;
use App\Entity\User;
use App\Entity\Zone;
use Symfony\Component\HttpFoundation\Response;

final class QuoteWorkflowTest extends AbstractWebTestCase
{
    public function testQuoteLinesSnapshotCalculationsAndGeneratePdf(): void
    {
        [$company, $user, $project, $measurement, $kit, $material, $kitMaterial] = $this->createQuoteContext();
        $otherUser = (new User())
            ->setEmail('quote-other@example.test')
            ->setPassword('unused-password')
            ->setName('Autre artisan')
            ->setCompany($company);
        $otherKit = (new Kit())
            ->setName('Kit privé')
            ->setLaborTime(1.0)
            ->setUser($otherUser);
        $this->persistAndFlush($otherUser, $otherKit);

        $this->client->loginUser($user);
        $this->client->request('GET', sprintf('/chantiers/%d', $project->getId()));
        self::assertResponseIsSuccessful();
        $this->client->submitForm('Créer un devis');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $quote = $this->entityManager->getRepository(Quote::class)->findOneBy(['project' => $project]);
        self::assertInstanceOf(Quote::class, $quote);
        self::assertMatchesRegularExpression('/^DEV-\d{4}-\d{6}$/', (string) $quote->getReference());
        self::assertSelectorExists(sprintf('select[name="quote_line[kit]"] option[value="%d"]', $kit->getId()));
        self::assertSelectorNotExists(sprintf('select[name="quote_line[kit]"] option[value="%d"]', $otherKit->getId()));

        $this->client->submitForm('Ajouter la ligne', [
            'quote_line[measurement]' => (string) $measurement->getId(),
            'quote_line[kit]' => (string) $kit->getId(),
            'quote_line[clientLabel]' => '',
            'quote_line[vatRate]' => '20',
        ]);
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.quote-lines', 'Plancher — Isolation');
        self::assertSelectorTextContains('.quote-lines', '60,00 kg');
        self::assertSelectorTextContains('.quote-lines', '150,00');
        self::assertSelectorTextContains('.quote-totals', '390,00');
        self::assertSelectorTextContains('.quote-totals', '78,00');
        self::assertSelectorTextContains('.quote-totals', '468,00');

        $line = $this->entityManager->getRepository(QuoteLine::class)->findOneBy(['quote' => $quote]);
        self::assertInstanceOf(QuoteLine::class, $line);
        self::assertSame(60.0, $line->getMaterialsSnapshot()[0]['quantity']);

        $material->setUnitPrice('100');
        $kitMaterial->setQuantity(10.0);
        $this->entityManager->flush();
        $this->client->request('GET', sprintf('/devis/%d', $quote->getId()));
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.quote-totals', '390,00');
        self::assertSelectorTextContains('.quote-lines', '60,00 kg');

        $this->client->request('GET', sprintf('/devis/%d/pdf', $quote->getId()));
        self::assertResponseIsSuccessful();
        self::assertSame('application/pdf', $this->client->getResponse()->headers->get('Content-Type'));
        self::assertStringStartsWith('%PDF-', $this->client->getResponse()->getContent());

        $this->client->request('GET', sprintf('/devis/%d', $quote->getId()));
        $this->client->submitForm('Marquer comme envoyé');
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        $this->entityManager->refresh($quote);
        self::assertSame('sent', $quote->getStatus());

        $this->client->request('POST', sprintf('/devis/%d', $quote->getId()), []);
        self::assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testQuotePdfRequiresCompanyLegalDetails(): void
    {
        [$company, $user, $project, $measurement, $kit] = $this->createQuoteContext(companyAddress: null);
        $company->setHourlyRate(40.0);
        $this->entityManager->flush();

        $this->client->loginUser($user);
        $this->client->request('GET', sprintf('/chantiers/%d', $project->getId()));
        $this->client->submitForm('Créer un devis');
        $this->client->followRedirect();
        $quote = $this->entityManager->getRepository(Quote::class)->findOneBy(['project' => $project]);
        self::assertInstanceOf(Quote::class, $quote);

        $this->client->submitForm('Ajouter la ligne', [
            'quote_line[measurement]' => (string) $measurement->getId(),
            'quote_line[kit]' => (string) $kit->getId(),
            'quote_line[vatRate]' => '0',
        ]);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $this->client->request('GET', sprintf('/devis/%d/pdf', $quote->getId()));
        self::assertResponseRedirects('/profil');
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Complétez la raison sociale, le SIRET et l’adresse');
    }

    public function testMeasurementAndZoneUsedByAQuoteCannotBeDeleted(): void
    {
        [, $user, $project, $measurement, $kit] = $this->createQuoteContext();
        $this->client->loginUser($user);

        $this->client->request('GET', sprintf('/chantiers/%d', $project->getId()));
        $this->client->submitForm('Créer un devis');
        $this->client->followRedirect();
        $quote = $this->entityManager->getRepository(Quote::class)->findOneBy(['project' => $project]);
        self::assertInstanceOf(Quote::class, $quote);

        $this->client->submitForm('Ajouter la ligne', [
            'quote_line[measurement]' => (string) $measurement->getId(),
            'quote_line[kit]' => (string) $kit->getId(),
            'quote_line[vatRate]' => '20',
        ]);
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();

        $measurementId = $measurement->getId();
        $zone = $measurement->getZone();
        self::assertInstanceOf(Zone::class, $zone);
        $zoneId = $zone->getId();

        $this->client->request('GET', sprintf('/chantiers/%d/cotes', $project->getId()));
        $measurementForm = $this->client->getCrawler()
            ->filter(sprintf('form[action="/chantiers/%d/cotes/%d/supprimer"]', $project->getId(), $measurementId))
            ->form();
        $this->client->submit($measurementForm);
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.form-errors', 'Cette cote est utilisée dans un devis');
        self::assertNotNull($this->entityManager->getRepository(Measurement::class)->find($measurementId));

        $this->client->request('GET', sprintf('/chantiers/%d', $project->getId()));
        $zoneForm = $this->client->getCrawler()
            ->filter(sprintf('form[action="/chantiers/%d/zones/%d/supprimer"]', $project->getId(), $zoneId))
            ->form();
        $this->client->submit($zoneForm);
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.form-errors', 'Cette zone contient une cote utilisée dans un devis');
        self::assertNotNull($this->entityManager->getRepository(Zone::class)->find($zoneId));
    }

    public function testPurchaseOrderCsvNeutralizesFormulaCells(): void
    {
        [, $user, $project, $measurement, $kit, $material] = $this->createQuoteContext();
        $material->setName('=HYPERLINK("https://example.test","open")');
        $this->entityManager->flush();
        $this->client->loginUser($user);

        $this->client->request('GET', sprintf('/chantiers/%d', $project->getId()));
        $this->client->submitForm('Créer un devis');
        $this->client->followRedirect();
        $quote = $this->entityManager->getRepository(Quote::class)->findOneBy(['project' => $project]);
        self::assertInstanceOf(Quote::class, $quote);

        $this->client->submitForm('Ajouter la ligne', [
            'quote_line[measurement]' => (string) $measurement->getId(),
            'quote_line[kit]' => (string) $kit->getId(),
            'quote_line[vatRate]' => '20',
        ]);
        $this->client->followRedirect();
        $this->client->request('GET', sprintf('/devis/%d/bon-de-commande/csv', $quote->getId()));

        self::assertResponseIsSuccessful();
        self::assertStringContainsString("'=HYPERLINK", (string) $this->client->getResponse()->getContent());
    }

    public function testQuoteLineFormExcludesLinearMeasurementsAndRejectsForeignKits(): void
    {
        [$company, $user, $project, $measurement] = $this->createQuoteContext();
        $linearMeasurement = (new Measurement())
            ->setName('Plinthe')
            ->setSurfaceCategory(Measurement::CATEGORY_LINEAR)
            ->setLength(4.0);
        $linearMeasurement->setZone($measurement->getZone());
        $foreignUser = (new User())
            ->setEmail('foreign-kit@example.test')
            ->setPassword('unused-password')
            ->setName('Autre artisan')
            ->setCompany($company);
        $foreignKit = (new Kit())
            ->setName('Kit non autorisé')
            ->setLaborTime(1.0)
            ->setUser($foreignUser);
        $this->persistAndFlush($linearMeasurement, $foreignUser, $foreignKit);

        $this->client->loginUser($user);
        $this->client->request('GET', sprintf('/chantiers/%d', $project->getId()));
        $this->client->submitForm('Créer un devis');
        $this->client->followRedirect();
        $quote = $this->entityManager->getRepository(Quote::class)->findOneBy(['project' => $project]);
        self::assertInstanceOf(Quote::class, $quote);
        self::assertSelectorExists(sprintf('select[name="quote_line[measurement]"] option[value="%d"]', $measurement->getId()));
        self::assertSelectorNotExists(sprintf('select[name="quote_line[measurement]"] option[value="%d"]', $linearMeasurement->getId()));

        $this->client->request('POST', sprintf('/devis/%d', $quote->getId()), [
            'quote_line' => [
                'measurement' => (string) $measurement->getId(),
                'kit' => (string) $foreignKit->getId(),
                'clientLabel' => '',
                'vatRate' => '20',
                '_token' => $this->client->getCrawler()->filter('input[name="quote_line[_token]"]')->attr('value'),
            ],
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertCount(0, $quote->getQuoteLines());
    }

    /**
     * @return array{Company, User, Project, Measurement, Kit, Material, KitMaterial}
     */
    private function createQuoteContext(?string $companyAddress = '10 rue des Artisans'): array
    {
        [$company, $user] = $this->createArtisan(
            'quote@example.test',
            'Entreprise Devis',
            'Artisan Devis',
            $companyAddress,
        );
        $company->setHourlyRate(40.0);
        $client = (new ProjectClient())
            ->setFullName('Client Test')
            ->setCompany($company);
        $project = (new Project())
            ->setName('Chantier Test')
            ->setClient($client);
        $zone = (new Zone())
            ->setName('Séjour');
        $project->addZone($zone);
        $measurement = (new Measurement())
            ->setName('Plancher')
            ->setSurfaceCategory(Measurement::CATEGORY_HORIZONTAL)
            ->setLength(4.0)
            ->setWidth(3.0);
        $zone->addMeasurement($measurement);

        $kit = (new Kit())
            ->setName('Isolation')
            ->setLaborTime(0.5)
            ->setUser($user);
        $material = (new Material())
            ->setName('Laine')
            ->setUnit('kg')
            ->setUnitPrice('2.5')
            ->setUser($user);
        $kitMaterial = (new KitMaterial())
            ->setMaterial($material)
            ->setQuantity(5.0);
        $kit->addKitMaterial($kitMaterial);

        $this->persistAndFlush($client, $project, $zone, $measurement, $kit, $material, $kitMaterial);

        return [$company, $user, $project, $measurement, $kit, $material, $kitMaterial];
    }
}
