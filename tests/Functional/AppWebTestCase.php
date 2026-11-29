<?php

namespace App\Tests\Functional;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * Base des tests fonctionnels : une vraie base MariaDB (rechargée par `composer test`),
 * une vraie connexion par le formulaire (avec son jeton CSRF), aucun faux service.
 */
abstract class AppWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    /** Gestionnaire d'entités frais, qui relit la base (le navigateur de test redémarre le noyau à chaque requête). */
    protected function em(): EntityManagerInterface
    {
        $em = static::getContainer()->get('doctrine')->getManager();
        $em->clear();

        return $em;
    }

    protected function login(string $email = 'demo@demo', string $password = 'demo'): void
    {
        $this->client->request('GET', '/login');
        $this->client->submitForm('Se connecter', ['email' => $email, 'password' => $password]);
    }

    /** Une vraie petite image PNG, prête à être envoyée par un formulaire. */
    protected function pngUpload(string $name = 'photo-test.png'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'png');
        $image = imagecreatetruecolor(40, 30);
        imagefill($image, 0, 0, imagecolorallocate($image, 20, 120, 220));
        imagepng($image, $path);
        imagedestroy($image);

        return new UploadedFile($path, $name, 'image/png', null, true);
    }

    protected function uploadDirectory(): string
    {
        return static::getContainer()->getParameter('app.uploadDirectory');
    }

    /** Envoie le formulaire de figure (création ou modification) avec les images données. */
    protected function submitTrickForm(string $url, array $fields, array $files = []): void
    {
        $crawler = $this->client->request('GET', $url);
        $token = $crawler->filter('input[name="trick[_token]"]')->attr('value');
        $fields['_token'] = $token;
        $fields['save'] = '';
        $this->client->request('POST', $url, ['trick' => $fields], $files ? ['trick' => $files] : []);
    }
}
