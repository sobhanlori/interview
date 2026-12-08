<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class WebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_duplicate_webhook_requests_create_only_one_message()
    {
        $payload = [
            'event_id' => 'event_123',
            'event_type' => 'message.created',
            'payload' => [
                'message_id' => 456,
                'text' => 'Hello World',
            ],
        ];

        // First request
        $response1 = $this->postJson('/webhook', $payload);

        // Second request with the same event_id
        $response2 = $this->postJson('/webhook', $payload);

        // Both requests should return COMPLETED
        $response1->assertOk()
            ->assertJson([
                'event_id' => 'event_123',
                'status' => 'COMPLETED',
            ]);

        $response2->assertOk()
            ->assertJson([
                'event_id' => 'event_123',
                'status' => 'COMPLETED',
            ]);

        // Two webhook alerts should be created
        $this->assertDatabaseCount('webhook_alerts', 2);

        // Only one message should be created
        $this->assertDatabaseCount('messages', 1);

        // Only one webhook event should be created
        $this->assertDatabaseCount('webhook_events', 1);
    }
}
