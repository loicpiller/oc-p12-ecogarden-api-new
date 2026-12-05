<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
final class ForbiddenResponse extends OA\Response
{
    public function __construct()
    {
        parent::__construct(response: Response::HTTP_FORBIDDEN, description: 'The user is not an administrator.');
    }
}
