<?php

namespace App\Mcp;

use Laravel\Mcp\Server\Registrar;

class ArticleMcpRegistrar extends Registrar
{
    protected static function authorizationServerMetadata(string $oauthPrefix): array
    {
        return array_replace(parent::authorizationServerMetadata($oauthPrefix), [
            'scopes_supported' => ['mcp:use', 'mcp:editorial'],
        ]);
    }

    protected static function protectedResourceMetadata(string $path): array
    {
        return array_replace(parent::protectedResourceMetadata($path), [
            'scopes_supported' => ['mcp:use', 'mcp:editorial'],
        ]);
    }
}
