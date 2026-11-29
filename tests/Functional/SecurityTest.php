<?php

namespace App\Tests\Functional;

use App\Entity\User;

class SecurityTest extends AppWebTestCase
{
    public function testLoginPageIsServed(): void
    {
        $this->client->request('GET', '/login');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('input[name="_csrf_token"]');
    }

    public function testDemoCanLogInThenOpenItsAccount(): void
    {
        $this->login();

        $this->assertResponseRedirects();
        $this->client->followRedirect();
        $this->assertResponseIsSuccessful();

        $this->client->request('GET', '/account');
        $this->assertResponseIsSuccessful();
    }

    public function testWrongPasswordIsRefused(): void
    {
        $this->login('demo@demo', 'pas-le-bon-mot-de-passe');

        $this->assertResponseRedirects('/login');
        $this->client->followRedirect();
        $this->assertSelectorExists('.alert-danger');

        $this->client->request('GET', '/account');
        $this->assertResponseRedirects('/login');
    }

    public function testUnknownUserIsRefused(): void
    {
        $this->login('personne@example.test', 'demo');

        $this->assertResponseRedirects('/login');
    }

    public function testLoginWithoutCsrfTokenIsRefused(): void
    {
        $this->client->request('POST', '/login', ['email' => 'demo@demo', 'password' => 'demo']);
        $this->client->request('GET', '/account');

        $this->assertResponseRedirects('/login');
    }

    public function testAccountCanBeUpdated(): void
    {
        $this->login();
        $crawler = $this->client->request('GET', '/account');
        $form = $crawler->selectButton('Enregistrer')->form();
        $originalFirstName = $form['account[firstName]']->getValue();

        $this->client->submitForm('Enregistrer', ['account[firstName]' => 'Prénom modifié']);
        $this->assertResponseIsSuccessful();
        $this->assertSame('Prénom modifié', $this->em()->getRepository(User::class)->findOneBy(['email' => 'demo@demo'])->getFirstName());

        $this->client->submitForm('Enregistrer', ['account[firstName]' => $originalFirstName]);
        $this->assertSame($originalFirstName, $this->em()->getRepository(User::class)->findOneBy(['email' => 'demo@demo'])->getFirstName());
    }

    public function testLostPasswordWithKnownEmailSendsTheLink(): void
    {
        $this->client->request('GET', '/lost-password');
        $this->client->submitForm('Valider', ['lost_password[email]' => 'demo@demo']);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Confirmation');
        $this->assertNotEmpty($this->em()->getRepository(User::class)->findOneBy(['email' => 'demo@demo'])->getToken());
    }

    public function testLostPasswordWithUnknownEmailSaysSo(): void
    {
        $this->client->request('GET', '/lost-password');
        $this->client->submitForm('Valider', ['lost_password[email]' => 'inconnu@example.test']);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.alert-danger', "Aucun compte n'existe");
    }

    public function testBehindTrustedProxyTheForwardedHeadersAreUsed(): void
    {
        $this->client->request('GET', '/login', [], [], [
            'REMOTE_ADDR' => '10.0.5.7',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.9',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_HOST' => 'ocp6.example.test',
            'HTTP_X_FORWARDED_PORT' => '443',
        ]);

        $request = $this->client->getRequest();
        $this->assertSame('203.0.113.9', $request->getClientIp());
        $this->assertTrue($request->isSecure());
        $this->assertSame('ocp6.example.test', $request->getHost());
    }

    public function testForwardedHeadersFromAPublicAddressAreIgnored(): void
    {
        $this->client->request('GET', '/login', [], [], [
            'REMOTE_ADDR' => '8.8.8.8',
            'HTTP_X_FORWARDED_FOR' => '203.0.113.9',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ]);

        $request = $this->client->getRequest();
        $this->assertSame('8.8.8.8', $request->getClientIp());
        $this->assertFalse($request->isSecure());
    }

    public function testLoginRedirectsBackToASitePageButNeverToAnotherSite(): void
    {
        // Referer du même site : retenu
        $this->client->request('GET', '/login', [], [], ['HTTP_REFERER' => 'http://localhost/trick/mute-grab']);
        $this->client->submitForm('Se connecter', ['email' => 'demo@demo', 'password' => 'demo']);
        $this->assertResponseRedirects('http://localhost/trick/mute-grab');

        // Referer d'un autre site : ignoré, retour à l'accueil
        static::ensureKernelShutdown();
        $this->client = static::createClient();
        $this->client->request('GET', '/login', [], [], ['HTTP_REFERER' => 'https://site-malveillant.example/piege']);
        $this->client->submitForm('Se connecter', ['email' => 'demo@demo', 'password' => 'demo']);
        $this->assertResponseRedirects('/');
    }
}
