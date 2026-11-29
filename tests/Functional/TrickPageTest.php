<?php

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;

class TrickPageTest extends AppWebTestCase
{
    public function testTrickPageShowsItsTitleAndFeaturedImage(): void
    {
        $this->client->request('GET', '/trick/mute-grab');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', 'Mute grab');
        $this->assertStringContainsString('/uploads/fixtures/snowboard-mute-grab-1.jpg', $this->client->getResponse()->getContent());
    }

    #[DataProvider('tabs')]
    public function testEachTabIsServed(string $tab): void
    {
        $this->client->request('GET', '/trick/mute-grab/' . $tab);

        $this->assertResponseIsSuccessful();
    }

    public static function tabs(): array
    {
        return [['gallery'], ['informations'], ['chat']];
    }

    public function testCommentsArePaginated(): void
    {
        $this->client->request('GET', '/trick/mute-grab/chat/2');

        $this->assertResponseIsSuccessful();
    }

    public function testUnknownTrickIs404(): void
    {
        $this->client->request('GET', '/trick/une-figure-inexistante');

        $this->assertResponseStatusCodeSame(404);
    }

    public function testAnonymousVisitorCannotOpenTheEditor(): void
    {
        $this->client->request('GET', '/trick/mute-grab/edit');
        $this->assertResponseRedirects('/login');

        $this->client->request('GET', '/trick/new');
        $this->assertResponseRedirects('/login');
    }
}
