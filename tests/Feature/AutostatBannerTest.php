<?php

namespace Tests\Feature;

use Tests\Concerns\PreparesDatabaseForTests;
use Tests\TestCase;

class AutostatBannerTest extends TestCase
{
    use PreparesDatabaseForTests;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepareDatabaseForTests();
    }

    public function test_visitor_keeps_the_same_variant(): void
    {
        $this->withCookie('autostat_banner', 'market')->get('/publications')
            ->assertSee('Покупаете машину в Грузии?')
            ->assertSee('utm_content=market')
            ->assertSee('banner_view')
            ->assertCookieMissing('autostat_banner');
    }

    public function test_new_visitor_gets_a_variant_to_remember(): void
    {
        $response = $this->get('/publications')->assertCookie('autostat_banner');

        $variant = $response->getCookie('autostat_banner')->getValue();
        $this->assertContains($variant, array_keys(__('web.autostat.variants', [], 'ru')));
        $response->assertSee('utm_content=' . $variant);
    }

    public function test_preview_shows_the_variant_without_counting_it(): void
    {
        $this->withCookie('autostat_banner', 'market')->get('/en/publications?banner=price')
            ->assertSee('utm_content=price')
            ->assertDontSee('banner_view');
    }

    public function test_every_language_has_the_same_variants(): void
    {
        $variants = array_keys(__('web.autostat.variants', [], 'ru'));

        foreach (['en', 'ka'] as $locale) {
            $this->assertSame($variants, array_keys(__('web.autostat.variants', [], $locale)));
        }
    }
}
