<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpsRelayTest extends TestCase
{
    public function test_queue_is_passed_through_with_auth_and_body(): void
    {
        Http::fake(['*/queue' => Http::response('{"id":"x1"}', 201)]);

        $this->call('POST', '/api/ops-relay/queue', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer s3cret', 'CONTENT_TYPE' => 'application/json',
        ], '{"title":"t","text":"b"}')
            ->assertStatus(201)->assertExactJson(['id' => 'x1']);

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '.workers.dev/queue')
            && $r->method() === 'POST'
            && $r->header('Authorization') === ['Bearer s3cret']
            && $r->body() === '{"title":"t","text":"b"}');
    }

    public function test_worker_status_comes_back_and_only_three_paths_exist(): void
    {
        Http::fake(['*/approved' => Http::response('{"error":"unauthorized"}', 401)]);

        $this->getJson('/api/ops-relay/approved')->assertStatus(401);
        $this->postJson('/api/ops-relay/telegram')->assertNotFound();
        $this->getJson('/api/ops-relay/queue')->assertStatus(405);
    }
}
