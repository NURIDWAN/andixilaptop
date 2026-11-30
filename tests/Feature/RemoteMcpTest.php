<?php

declare(strict_types=1);

use Illuminate\Testing\TestResponse;

it('publishes MCP OAuth discovery metadata', function (): void {
    $response = $this->get('/.well-known/oauth-authorization-server');

    $response->assertOk()
        ->assertJsonPath('authorization_endpoint', url('/oauth/authorize'))
        ->assertJsonPath('token_endpoint', url('/oauth/token'))
        ->assertJsonPath('registration_endpoint', url('/oauth/register'))
        ->assertJsonPath('code_challenge_methods_supported.0', 'S256');
});

it('publishes protected resource metadata for the MCP endpoint', function (): void {
    $response = $this->get('/.well-known/oauth-protected-resource/mcp/app');

    $response->assertOk()
        ->assertJsonPath('resource', url('/mcp/app'))
        ->assertJsonPath('authorization_servers.0', url('/'));
});

it('requires an API token for the remote MCP endpoint', function (): void {
    /** @var TestResponse $response */
    $response = $this->postJson('/mcp/app', [
        'jsonrpc' => '2.0',
        'id' => 1,
        'method' => 'initialize',
        'params' => [],
    ]);

    $response->assertUnauthorized()
        ->assertHeader('WWW-Authenticate');
});
