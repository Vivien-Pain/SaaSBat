<?php

namespace App\Tests\Functional;

use App\Entity\Company;
use App\Entity\User;
use App\Tests\AbstractWebTestCase;
use Symfony\Component\Validator\Validator\ValidatorInterface;

final class SecurityAndProfileTest extends AbstractWebTestCase
{
    public function testDuplicateUserEmailsFailValidationBeforePersistence(): void
    {
        [, $user] = $this->createArtisan('duplicate@example.test', 'Entreprise existante', 'Artisan existant');
        $duplicate = (new User())
            ->setEmail((string) $user->getEmail())
            ->setPassword('unused-password')
            ->setName('Autre utilisateur');
        $validator = $this->client->getContainer()->get(ValidatorInterface::class);

        $violations = $validator->validate($duplicate);

        self::assertCount(1, $violations);
        self::assertSame('email', $violations[0]->getPropertyPath());
    }

    public function testAnonymousVisitorsMustAuthenticateForPrivatePages(): void
    {
        foreach (['/chantiers', '/clients', '/kits', '/profil'] as $path) {
            $this->client->request('GET', $path);
            self::assertResponseRedirects('/login');
        }

        $this->client->request('GET', '/admin');
        self::assertResponseRedirects('/admin/login');
    }

    public function testUserCanChooseAndKeepSpanishAsTheirInterfaceLanguage(): void
    {
        [, $user] = $this->createArtisan('locale@example.test', 'Empresa de prueba', 'Prueba de idioma', 'Calle Mayor 1');
        $this->client->loginUser($user);

        $this->client->request('GET', '/profil');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('html[lang="fr"]');
        self::assertCount(3, $this->client->getCrawler()->filter('select[name="profile_form[locale]"] option'));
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
        $this->client->submitForm('Enregistrer', $profileData + ['profile_form[locale]' => 'es']);
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('html[lang="es"]');
        self::assertSelectorTextContains('h1', 'Editar mi perfil');

        $this->client->request('GET', '/chantiers');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.sidebar-label', 'Obras');
        self::assertSelectorTextContains('.empty-state h2', 'No hay obras en curso');

        $this->client->request('GET', '/profil');
        $this->client->submitForm('Guardar', $profileData + ['profile_form[locale]' => 'en']);
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('html[lang="en"]');
        self::assertSelectorTextContains('h1', 'Edit my profile');

        $this->client->request('GET', '/chantiers');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.sidebar-label', 'Projects');
        self::assertSelectorTextContains('.empty-state h2', 'No active projects');
    }

    public function testLanguageAndUnitSystemPreferencesAreIndependent(): void
    {
        [, $user] = $this->createArtisan('preferences@example.test', 'Preference Company', 'Preferences Test', 'Main Street 1');
        self::assertSame('metric', $user->getUnitSystem());
        $this->client->loginUser($user);

        $this->client->request('GET', '/profil');
        self::assertCount(2, $this->client->getCrawler()->filter('select[name="profile_form[unitSystem]"] option'));
        $profileData = [
            'profile_form[name]' => 'Preferences Test',
            'profile_form[email]' => 'preferences@example.test',
            'profile_form[companyName]' => 'Preference Company',
            'profile_form[companySiret]' => '12345678901234',
            'profile_form[companyAddress]' => 'Main Street 1',
        ];
        $this->client->submitForm('Enregistrer', $profileData + [
            'profile_form[locale]' => 'en',
            'profile_form[unitSystem]' => 'metric',
        ]);
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('html[lang="en"]');
        self::assertSelectorExists('select[name="profile_form[unitSystem]"] option[value="metric"][selected]');

        $this->client->submitForm('Save', $profileData + [
            'profile_form[locale]' => 'es',
            'profile_form[unitSystem]' => 'imperial',
        ]);
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('html[lang="es"]');
        self::assertSelectorExists('select[name="profile_form[unitSystem]"] option[value="imperial"][selected]');

        $this->entityManager->clear();
        $savedUser = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'preferences@example.test']);
        self::assertInstanceOf(User::class, $savedUser);
        self::assertSame('es', $savedUser->getLocale());
        self::assertSame('imperial', $savedUser->getUnitSystem());
    }

    public function testCompanyHourlyRateCanBeSavedFromProfile(): void
    {
        [$company, $user] = $this->createArtisan('hourly-rate@example.test', 'Entreprise Test', 'Taux Test', '10 rue des Artisans');
        $companyId = $company->getId();
        $this->client->loginUser($user);

        $this->client->request('GET', '/profil');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="profile_form[companyHourlyRate]"]');
        $this->client->submitForm('Enregistrer', [
            'profile_form[name]' => 'Taux Test',
            'profile_form[email]' => 'hourly-rate@example.test',
            'profile_form[companyName]' => 'Entreprise Test',
            'profile_form[companySiret]' => '12345678901234',
            'profile_form[companyAddress]' => '10 rue des Artisans',
            'profile_form[companyHourlyRate]' => '42.75',
        ]);
        $this->client->followRedirect();

        self::assertResponseIsSuccessful();
        $this->entityManager->clear();
        $savedCompany = $this->entityManager->getRepository(Company::class)->find($companyId);
        self::assertInstanceOf(Company::class, $savedCompany);
        self::assertEqualsWithDelta(42.75, $savedCompany->getHourlyRate(), 0.001);

        $this->client->request('GET', '/profil');
        $this->client->submitForm('Enregistrer', [
            'profile_form[name]' => 'Taux Test',
            'profile_form[email]' => 'hourly-rate@example.test',
            'profile_form[companyName]' => 'Entreprise Test',
            'profile_form[companySiret]' => '12345678901234',
            'profile_form[companyAddress]' => '10 rue des Artisans',
            'profile_form[companyHourlyRate]' => '-1',
        ]);
        self::assertResponseStatusCodeSame(422);

        $this->entityManager->clear();
        $savedCompany = $this->entityManager->getRepository(Company::class)->find($companyId);
        self::assertInstanceOf(Company::class, $savedCompany);
        self::assertEqualsWithDelta(42.75, $savedCompany->getHourlyRate(), 0.001);
    }
}
