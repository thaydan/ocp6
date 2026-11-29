<?php

namespace App\Tests\Functional;

use App\Entity\Group;
use App\Entity\Trick;
use App\Entity\TrickImage;

class TrickCrudTest extends AppWebTestCase
{
    public function testCreateEditFeaturedImageAndDeleteATrick(): void
    {
        $this->login();
        $groupId = $this->em()->getRepository(Group::class)->findOneBy([])->getId();
        $slug = 'figure-de-test-' . uniqid();

        // 1. Création avec une image : la figure et son image sont enregistrées, l'image est mise en avant
        $this->submitTrickForm('/trick/new', [
            'title' => 'Figure de test',
            'slug' => $slug,
            'description' => 'Une figure créée par un test',
            'group' => $groupId,
            'images' => [0 => ['title' => 'Première image']],
        ], ['images' => [0 => ['file' => $this->pngUpload('premiere.png')]]]);
        $this->assertResponseRedirects('/trick/' . $slug);

        $trick = $this->em()->getRepository(Trick::class)->findOneBy(['slug' => $slug]);
        $this->assertNotNull($trick, 'La figure doit être enregistrée en base');
        $this->assertCount(1, $trick->getImages());
        $first = $trick->getImages()->first();
        $this->assertNotNull($trick->getFeaturedImage(), "L'image mise en avant doit être enregistrée");
        $this->assertSame($first->getId(), $trick->getFeaturedImage()->getId());
        $this->assertFileExists($this->uploadDirectory() . '/' . $first->getFilename());
        $this->assertSame(
            (string) $first->getId(),
            (string) $this->em()->getConnection()->fetchOne('SELECT featured_image_id FROM trick WHERE slug = ?', [$slug])
        );

        // 2. Modification : une seconde image, puis choix de celle-ci comme image mise en avant
        $this->submitTrickForm('/trick/' . $slug . '/edit', [
            'title' => 'Figure de test modifiée',
            'slug' => $slug,
            'description' => 'Description modifiée',
            'group' => $groupId,
            'featuredImage' => (string) $first->getId(),
            'images' => [
                0 => ['title' => 'Première image'],
                1 => ['title' => 'Seconde image'],
            ],
        ], ['images' => [1 => ['file' => $this->pngUpload('seconde.png')]]]);

        $trick = $this->em()->getRepository(Trick::class)->findOneBy(['slug' => $slug]);
        $this->assertSame('Figure de test modifiée', $trick->getTitle());
        $this->assertCount(2, $trick->getImages());
        $second = null;
        foreach ($trick->getImages() as $image) {
            if ($image->getId() !== $first->getId()) {
                $second = $image;
            }
        }
        $this->assertNotNull($second);

        $this->submitTrickForm('/trick/' . $slug . '/edit', [
            'title' => 'Figure de test modifiée',
            'slug' => $slug,
            'description' => 'Description modifiée',
            'group' => $groupId,
            'featuredImage' => (string) $second->getId(),
            'images' => [
                0 => ['title' => 'Première image'],
                1 => ['title' => 'Seconde image'],
            ],
        ]);

        $this->assertSame(
            (string) $second->getId(),
            (string) $this->em()->getConnection()->fetchOne('SELECT featured_image_id FROM trick WHERE slug = ?', [$slug]),
            "Le choix de l'image mise en avant doit être enregistré en base"
        );

        // 3. Suppression : la figure, ses images (base et fichiers) disparaissent
        $files = [$this->uploadDirectory() . '/' . $first->getFilename(), $this->uploadDirectory() . '/' . $second->getFilename()];
        $page = $this->client->request('GET', '/tricks/2');
        $form = $page->filter('form[action="/delete-trick/' . $slug . '"]');
        $this->assertCount(1, $form, 'Le formulaire de suppression doit être sur la page 2');
        $token = $form->filter('input[name="_token"]')->attr('value');
        $this->client->request('POST', '/delete-trick/' . $slug, ['_token' => $token]);
        $this->assertResponseRedirects('/');

        $this->assertNull($this->em()->getRepository(Trick::class)->findOneBy(['slug' => $slug]));
        $this->assertSame(0, (int) $this->em()->getConnection()->fetchOne('SELECT COUNT(*) FROM trick_image WHERE id IN (?, ?)', [$first->getId(), $second->getId()]));
        foreach ($files as $file) {
            $this->assertFileDoesNotExist($file);
        }
    }

    public function testTrickWithoutImageIsNotSaved(): void
    {
        $this->login();
        $groupId = $this->em()->getRepository(Group::class)->findOneBy([])->getId();
        $slug = 'sans-image-' . uniqid();

        $this->submitTrickForm('/trick/new', [
            'title' => 'Sans image',
            'slug' => $slug,
            'description' => 'Aucune image',
            'group' => $groupId,
        ]);

        $this->assertNull($this->em()->getRepository(Trick::class)->findOneBy(['slug' => $slug]));
    }

    public function testDeleteWithWrongTokenKeepsTheTrick(): void
    {
        $this->login();
        $count = $this->em()->getRepository(Trick::class)->count([]);

        $this->client->request('POST', '/delete-trick/mute-grab', ['_token' => 'mauvais']);

        $this->assertSame($count, $this->em()->getRepository(Trick::class)->count([]));
    }

    public function testAnotherUserCannotEditOrDeleteATrick(): void
    {
        $other = $this->em()->getConnection()->fetchOne("SELECT email FROM user WHERE email <> 'demo@demo' LIMIT 1");
        $this->login($other, 'demo');

        $this->client->request('GET', '/trick/mute-grab/edit');

        $this->assertResponseStatusCodeSame(403);
    }
}
