<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

#[\Attribute(\Attribute::TARGET_METHOD)]
final class IdParameter extends OA\Parameter
{
    public function __construct()
    {
        parent::__construct(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer', minimum: 1));
    }
}
