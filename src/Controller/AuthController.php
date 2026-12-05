<?php

namespace App\Controller;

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
    #[OA\RequestBody(
        required: true,
        content: new OA\JsonContent(
            required: ['login', 'password'],
            properties: [
                new OA\Property(property: 'login', type: 'string'),
                new OA\Property(property: 'password', type: 'string'),
            ],
        ),
    )]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'The credentials are valid. Send the token in the "Authorization: Bearer <token>" header.',
        content: new OA\JsonContent(properties: [new OA\Property(property: 'token', type: 'string')]),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'The request body is not valid JSON, or a field is missing.')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, description: 'The login or the password is not valid.')]
    public function auth(): never
    {
        // The json_login authenticator of the firewall handles this route, so this action never runs.
        // The action declares the route and its API documentation.
        throw new \LogicException('The json_login authenticator of the firewall handles this route.');
    }
}
