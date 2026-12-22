<?php

namespace Tests\Feature;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Tests\TestCase;

class LoadEnergyCommandTest extends TestCase
{
    public function testGoesThroughTheConfiguredProxyWithATimeout(): void
    {
        config(['services.energy.proxy' => 'http://proxy.test:8080']);
        $mock = $this->mockClient(new Response(200, [], '{"status":200,"data":[]}'));

        $this->artisan('app:load-energy')->assertSuccessful();

        $this->assertSame('http://proxy.test:8080', $mock->getLastOptions()['proxy']);
        $this->assertSame(30, $mock->getLastOptions()['timeout']);
    }

    public function testConnectionFailureIsReportedWithoutCrashing(): void
    {
        $this->mockClient(new ConnectException('timed out', new Request('POST', 'test')));

        $this->artisan('app:load-energy')
            ->expectsOutputToContain('Energo-Pro API request failed: timed out')
            ->assertSuccessful();
    }

    private function mockClient(mixed $result): MockHandler
    {
        $mock = new MockHandler([$result]);
        $this->app->instance(Client::class, new Client(['handler' => HandlerStack::create($mock)]));

        return $mock;
    }
}
