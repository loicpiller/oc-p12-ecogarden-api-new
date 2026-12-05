<?php

namespace App\Controller;

use App\Dto\CreateUserPayload;
use App\Entity\City;
use App\Entity\User;
use App\Repository\CityRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Attribute\RateLimit;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'User')]
final class UserController extends AbstractController
{
    #[Route('/user', name: 'user_create', methods: ['POST'])]
    #[Security(name: null)]
    #[RateLimit('user_create')]
    #[OA\Response(
        response: Response::HTTP_CREATED,
        description: 'The account is created.',
        content: new Model(type: User::class, groups: ['user:read']),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'The request body is not valid JSON.')]
    #[OA\Response(response: Response::HTTP_CONFLICT, description: 'The login is already used.')]
    #[OA\Response(response: Response::HTTP_UNSUPPORTED_MEDIA_TYPE, description: 'The request body is not JSON.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'A field is missing or not valid.')]
    #[OA\Response(response: Response::HTTP_TOO_MANY_REQUESTS, description: 'Too many requests from this IP address. The Retry-After header gives the number of seconds to wait.')]
    public function create(
        #[MapRequestPayload] CreateUserPayload $payload,
        CityRepository $cityRepository,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        $cityName = trim($payload->city);
        $city = $cityRepository->findOneByNameIgnoringCase($cityName);
        if (null === $city) {
            $city = (new City())->setName($cityName);
            $entityManager->persist($city);
        }

        $user = (new User())
            ->setLogin(trim($payload->login))
            ->setCity($city);
        $user->setPassword($passwordHasher->hashPassword($user, $payload->password));
        $entityManager->persist($user);

        // The unique index on the login also covers two requests that create the same login at the same time.
        try {
            $entityManager->flush();
        } catch (UniqueConstraintViolationException $exception) {
            throw new ConflictHttpException('This login is already used.', $exception);
        }

        return $this->json($user, Response::HTTP_CREATED, context: ['groups' => ['user:read']]);
    }
}
