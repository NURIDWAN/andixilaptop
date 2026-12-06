<?php

namespace App\Http\Controllers\Mcp;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Mcp\Server\Http\Controllers\OAuthRegisterController;

class RegisterArticleClientController extends OAuthRegisterController
{
    public function __invoke(Request $request): JsonResponse
    {
        $response = parent::__invoke($request);
        if ($response->getStatusCode() === 201) {
            $response->setData(array_replace($response->getData(true), [
                'scope' => 'mcp:use mcp:editorial',
            ]));
        }

        return $response;
    }

    protected function grantMcpScope(mixed $client): void
    {
        parent::grantMcpScope($client);
        if ($client instanceof Model && is_array($client->getAttribute('scopes'))) {
            $client->forceFill(['scopes' => array_values(array_unique([
                ...$client->getAttribute('scopes'), 'mcp:editorial',
            ]))])->save();
        }
    }
}
