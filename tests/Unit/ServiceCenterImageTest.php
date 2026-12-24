<?php

namespace Tests\Unit;

use App\Support\ServiceCenterImage;
use Tests\TestCase;

/** Фото центров: у каждого файла есть автор и лицензия, дубли и составные центры находят своё фото. */
class ServiceCenterImageTest extends TestCase
{
    public function test_every_credited_photo_exists_and_has_attribution(): void
    {
        foreach (config('service_center_images') as $key => $credit) {
            $this->assertFileExists(public_path("images/service-centers/{$key}.jpg"));
            $this->assertFileExists(public_path("images/service-centers/thumb/{$key}.jpg"));
            $this->assertNotSame('', $credit['author'], $key);
            $this->assertNotSame('', $credit['license'], $key);
            $this->assertStringStartsWith('https://commons.wikimedia.org/', $credit['source'], $key);
        }
    }

    public function test_duplicate_and_combined_slugs_use_the_base_photo(): void
    {
        $this->assertSame('kutaisi', ServiceCenterImage::forSlug('kutaisi')['key']);
        $this->assertSame('dmanisi', ServiceCenterImage::forSlug('dmanisi-2')['key']);
        $this->assertSame('khelvachauri', ServiceCenterImage::forSlug('kelvachauri')['key']);
        $this->assertSame('tbilisi', ServiceCenterImage::forSlug('tbilisi-gardabani')['key']);
        $this->assertSame('kazbegi', ServiceCenterImage::forSlug('stepantsminda')['key']);
    }

    public function test_unknown_center_has_no_photo(): void
    {
        $this->assertNull(ServiceCenterImage::forSlug('nowhere'));
        $this->assertNull(ServiceCenterImage::forSlug(null));
    }

    public function test_telegram_credit_links_author_and_license(): void
    {
        $credit = ServiceCenterImage::telegramCredit(ServiceCenterImage::forSlug('batumi'));

        $this->assertStringContainsString('📷', $credit);
        $this->assertStringContainsString('commons.wikimedia.org', $credit);
        $this->assertStringContainsString('creativecommons.org', $credit);
    }
}
