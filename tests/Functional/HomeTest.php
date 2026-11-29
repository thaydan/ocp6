<?php

namespace App\Tests\Functional;

use App\Entity\Trick;

class HomeTest extends AppWebTestCase
{
    public function testHomeListsTenTricksOnFirstPage(): void
    {
        $crawler = $this->client->request('GET', '/');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorExists('a[href="/trick/mute-grab"]');
        $links = $crawler->filter('a[href^="/trick/"]')->each(fn ($a) => $a->attr('href'));
        $this->assertCount(10, array_unique($links));
    }

    public function testPaginationShowsTheRemainingTricks(): void
    {
        $tricks = $this->em()->getRepository(Trick::class)->findBy([], ['id' => 'ASC'], 10, 10);
        $this->assertNotEmpty($tricks, 'Les fixtures doivent donner plus de 10 figures');

        $this->client->request('GET', '/tricks/2');

        $this->assertResponseIsSuccessful();
        foreach ($tricks as $trick) {
            $this->assertSelectorExists('a[href="/trick/' . $trick->getSlug() . '"]');
        }
        $this->assertSelectorNotExists('a[href="/trick/mute-grab"]');
    }

    public function testNextPageLinkExistsOnFirstPage(): void
    {
        $this->client->request('GET', '/');

        $this->assertSelectorExists('a[href^="/tricks/2"]');
    }

    public function testUnknownPageIs404(): void
    {
        $this->client->request('GET', '/cette-page-n-existe-pas');

        $this->assertResponseStatusCodeSame(404);
    }
}
