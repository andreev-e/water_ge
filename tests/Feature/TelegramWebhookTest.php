<?php

namespace Tests\Feature;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Longman\TelegramBot\Entities\Update;
use Longman\TelegramBot\Request as BotRequest;
use Longman\TelegramBot\Telegram;
use Tests\TestCase;

class TelegramWebhookTest extends TestCase
{
    private const TOKEN = '123456:test-token';

    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.telegram-bot-api.token' => self::TOKEN, 'services.telegram-bot-api.username' => 'test_bot']);

        // The client is set after the bot is built: the constructor creates its own.
        app(Telegram::class);
        $stack = HandlerStack::create(new MockHandler(array_fill(0, 5, new Response(200, [], '{"ok":true,"result":true}'))));
        $stack->push(Middleware::history($this->sent));
        BotRequest::setClient(new Client(['base_uri' => 'https://api.telegram.org', 'handler' => $stack]));
    }

    public function testRejectsCallersOutsideTheTelegramNetwork(): void
    {
        $this->webhook('/start', '8.8.8.8')->assertForbidden();

        $this->assertSame([], $this->sent);
    }

    public function testAcceptsTelegram(): void
    {
        $this->webhook('/start')->assertOk();
    }

    public function testAnswersACommand(): void
    {
        app(Telegram::class)->processUpdate(new Update($this->update('/start'), 'test_bot'));

        $this->assertCount(1, $this->sent);
        $this->assertStringEndsWith('/sendMessage', $this->sent[0]['request']->getUri()->getPath());
    }

    private function webhook(string $text, string $ip = '149.154.167.220')
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson('/api/telegram/webhook/' . self::TOKEN, $this->update($text));
    }

    private function update(string $text): array
    {
        return [
            'update_id' => 1,
            'message' => [
                'message_id' => 1,
                'date' => 1700000000,
                'chat' => ['id' => 42, 'type' => 'private'],
                'from' => ['id' => 42, 'is_bot' => false, 'first_name' => 'Test', 'language_code' => 'ru'],
                'text' => $text,
                'entities' => [['type' => 'bot_command', 'offset' => 0, 'length' => strlen($text)]],
            ],
        ];
    }
}
