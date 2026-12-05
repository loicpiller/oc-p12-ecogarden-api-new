<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
final class UnauthorizedResponse extends OA\Response
{
    public function __construct()
    {
        parent::__construct(response: Response::HTTP_UNAUTHORIZED, description: 'The token is missing, invalid or expired.');
    }
}
