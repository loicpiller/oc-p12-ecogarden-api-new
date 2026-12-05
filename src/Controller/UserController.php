<?php

namespace App\Controller;

use App\Dto\CreateUserPayload;
use App\Dto\PaginationQuery;
use App\Dto\UpdateUserPayload;
use App\Entity\City;
use App\Entity\User;
use App\Enum\Role;
use App\Repository\CityRepository;
use App\Repository\UserRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use Nelmio\ApiDocBundle\Attribute\Security;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Attribute\RateLimit;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[OA\Tag(name: 'User')]
final class UserController extends AbstractController
{
    use PathParameterTrait;

    #[Route('/user', name: 'user_list', methods: ['GET'])]
    #[IsGranted(Role::ADMIN->value)]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'A page of accounts, sorted by id.',
        content: new OA\JsonContent(
            properties: [
                new OA\Property(property: 'items', type: 'array', items: new OA\Items(ref: new Model(type: User::class, groups: ['user:read']))),
                new OA\Property(property: 'page', type: 'integer'),
                new OA\Property(property: 'limit', type: 'integer'),
                new OA\Property(property: 'total', description: 'The number of accounts on all pages.', type: 'integer'),
            ],
        ),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'The page or the limit is not valid.')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, description: 'The token is missing, invalid or expired.')]
    #[OA\Response(response: Response::HTTP_FORBIDDEN, description: 'The user is not an administrator.')]
    public function list(
        UserRepository $userRepository,
        #[MapQueryString(validationFailedStatusCode: Response::HTTP_BAD_REQUEST)] PaginationQuery $query = new PaginationQuery(),
    ): JsonResponse {
        $users = $userRepository->findPage($query->page, $query->limit);

        return $this->json([
            'items' => iterator_to_array($users, false),
            'page' => $query->page,
            'limit' => $query->limit,
            'total' => \count($users),
        ], context: ['groups' => ['user:read']]);
    }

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
        $user = (new User())
            ->setLogin($payload->login)
            ->setCity($this->findOrCreateCity($payload->city, $cityRepository, $entityManager));
        $user->setPassword($passwordHasher->hashPassword($user, $payload->password));
        $entityManager->persist($user);
        $this->flush($entityManager);

        return $this->json($user, Response::HTTP_CREATED, context: ['groups' => ['user:read']]);
    }

    #[Route('/user/{id}', name: 'user_update', methods: ['PATCH'])]
    #[IsGranted(Role::ADMIN->value)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer', minimum: 1))]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'The account is updated. The fields that the request does not send keep their value.',
        content: new Model(type: User::class, groups: ['user:read']),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'The id is not a positive integer, or the request body is not valid JSON.')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, description: 'The token is missing, invalid or expired.')]
    #[OA\Response(response: Response::HTTP_FORBIDDEN, description: 'The user is not an administrator.')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No account has this id.')]
    #[OA\Response(response: Response::HTTP_CONFLICT, description: 'The login is already used, or the administrator changes their own role.')]
    #[OA\Response(response: Response::HTTP_UNSUPPORTED_MEDIA_TYPE, description: 'The request body is not JSON.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'A field is not valid.')]
    public function update(
        string $id,
        #[MapRequestPayload] UpdateUserPayload $payload,
        UserRepository $userRepository,
        CityRepository $cityRepository,
        UserPasswordHasherInterface $passwordHasher,
        ValidatorInterface $validator,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        // The specifications ask for PUT. PATCH is the HTTP method for a partial update (RFC 5789).
        $user = $this->findUser($id, $userRepository, $validator);
        if (null !== $payload->role && $payload->role !== $user->getRole()) {
            $this->denyForCurrentUser($user, 'An administrator cannot change their own role.');
            $user->setRole($payload->role);
        }
        if (null !== $payload->login) {
            $user->setLogin($payload->login);
        }
        if (null !== $payload->password) {
            $user->setPassword($passwordHasher->hashPassword($user, $payload->password));
        }
        if (null !== $payload->city) {
            $user->setCity($this->findOrCreateCity($payload->city, $cityRepository, $entityManager));
        }
        $this->flush($entityManager);

        return $this->json($user, context: ['groups' => ['user:read']]);
    }

    #[Route('/user/{id}', name: 'user_delete', methods: ['DELETE'])]
    #[IsGranted(Role::ADMIN->value)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer', minimum: 1))]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'The account is deleted.')]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'The id is not a positive integer.')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, description: 'The token is missing, invalid or expired.')]
    #[OA\Response(response: Response::HTTP_FORBIDDEN, description: 'The user is not an administrator.')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No account has this id.')]
    #[OA\Response(response: Response::HTTP_CONFLICT, description: 'The administrator deletes their own account.')]
    public function delete(string $id, UserRepository $userRepository, ValidatorInterface $validator, EntityManagerInterface $entityManager): void
    {
        $user = $this->findUser($id, $userRepository, $validator);
        $this->denyForCurrentUser($user, 'An administrator cannot delete their own account.');
        $entityManager->remove($user);
        $entityManager->flush();
    }

    /**
     * Same reason as AdviceController::findAdvice(): resolving the user from the route would give a 404 before the 403.
     */
    private function findUser(string $id, UserRepository $userRepository, ValidatorInterface $validator): User
    {
        $id = $this->validatePathParameter($validator, 'id', $id, self::MAX_ID);

        return $userRepository->find($id) ?? throw new NotFoundHttpException(\sprintf('The user %d was not found.', $id));
    }

    /**
     * An administrator cannot remove their own access, so the API always keeps at least one administrator.
     */
    private function denyForCurrentUser(User $user, string $message): void
    {
        if ($user->getUserIdentifier() === $this->getUser()?->getUserIdentifier()) {
            throw new ConflictHttpException($message);
        }
    }

    private function findOrCreateCity(string $name, CityRepository $cityRepository, EntityManagerInterface $entityManager): City
    {
        $name = trim($name);
        $city = $cityRepository->findOneByNameIgnoringCase($name);
        if (null === $city) {
            $city = (new City())->setName($name);
            $entityManager->persist($city);
        }

        return $city;
    }

    private function flush(EntityManagerInterface $entityManager): void
    {
        // The unique index on the login also covers two requests that save the same login at the same time.
        try {
            $entityManager->flush();
        } catch (UniqueConstraintViolationException $exception) {
            throw new ConflictHttpException('This login is already used.', $exception);
        }
    }
}
