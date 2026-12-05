<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;
use Symfony\Component\HttpFoundation\Response;

#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::TARGET_METHOD)]
final class UnsupportedMediaTypeResponse extends OA\Response
{
    public function __construct()
    {
        parent::__construct(response: Response::HTTP_UNSUPPORTED_MEDIA_TYPE, description: 'The request body is not JSON.');
    }
}
