<?php

namespace App\Controller;

use App\Dto\AuthPayload;
use Nelmio\ApiDocBundle\Attribute\Model;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Authentication')]
final class AuthController extends AbstractController
{
    #[Route('/auth', name: 'auth', methods: ['POST'])]
    #[Security(name: null)]
    #[OA\RequestBody(required: true, content: new Model(type: AuthPayload::class))]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'The credentials are valid. Send the token in the "Authorization: Bearer <token>" header.',
        content: new OA\JsonContent(properties: [new OA\Property(property: 'token', type: 'string')]),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'The request body is not valid JSON.')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, description: 'The login or the password is not valid.')]
    #[OA\Response(response: Response::HTTP_UNSUPPORTED_MEDIA_TYPE, description: 'The request body is not JSON.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'A field is missing or not valid.')]
    #[OA\Response(response: Response::HTTP_TOO_MANY_REQUESTS, description: 'Too many failed attempts for this login or IP address. The Retry-After header gives the number of seconds to wait.')]
    public function auth(): never
    {
        // App\Security\LoginAuthenticator handles this route, so this action never runs.
        // The action declares the route and its API documentation.
        throw new \LogicException('App\\Security\\LoginAuthenticator handles this route.');
    }
}
