<?php

namespace Tests\Feature;

use App\Models\ServiceCenter;
use Tests\Concerns\PreparesDatabaseForTests;
use Tests\TestCase;

class ServiceCenterPagesTest extends TestCase
{
    use PreparesDatabaseForTests;

    protected function setUp(): void
    {
        parent::setUp();

        $this->prepareDatabaseForTests();
    }

    public function test_pages_of_a_center_with_a_photo_open(): void
    {
        $center = ServiceCenter::query()->create(['name' => 'ქუთაისი', 'name_ru' => 'Кутаиси']);

        $this->get('/service-centers')->assertOk()->assertSee('/images/service-centers/thumb/kutaisi.jpg');
        $this->get('/service-centers/' . $center->slug)->assertOk()->assertSee('/images/service-centers/kutaisi.jpg');
    }
}
