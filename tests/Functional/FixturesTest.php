<?php

namespace App\Tests\Functional;

class FixturesTest extends AppWebTestCase
{
    public function testEveryImageOfTheDemoDataExistsOnDisk(): void
    {
        $filenames = $this->em()->getConnection()->fetchFirstColumn("SELECT filename FROM trick_image WHERE filename LIKE 'fixtures/%'");
        $this->assertNotEmpty($filenames);

        foreach ($filenames as $filename) {
            $this->assertFileExists($this->uploadDirectory() . '/' . $filename, "L'image de démonstration $filename est référencée en base mais absente du disque");
        }
    }

    public function testEveryTrickHasAFeaturedImage(): void
    {
        $withoutFeatured = $this->em()->getConnection()->fetchOne('SELECT COUNT(*) FROM trick WHERE featured_image_id IS NULL');

        $this->assertSame(0, (int) $withoutFeatured);
    }
}
