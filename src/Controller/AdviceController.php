<?php

namespace App\Controller;

use App\Dto\CreateAdvicePayload;
use App\Dto\UpdateAdvicePayload;
use App\Entity\Advice;
use App\Enum\Month;
use App\Enum\Role;
use App\Repository\AdviceRepository;
use Doctrine\ORM\EntityManagerInterface;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[OA\Tag(name: 'Advice')]
final class AdviceController extends AbstractController
{
    // The id column is a PostgreSQL integer: a larger id makes the query fail.
    private const MAX_ID = 2147483647;

    #[Route('/advice/{month}', name: 'advice_list_by_month', methods: ['GET'])]
    #[OA\Parameter(
        name: 'month',
        description: 'Month number: 1 for January, 12 for December.',
        in: 'path',
        schema: new OA\Schema(type: 'integer', maximum: 12, minimum: 1),
    )]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'The advice for the month.',
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: Advice::class, groups: ['advice:read']))),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'The month is not a number between 1 and 12.')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, description: 'The token is missing, invalid or expired.')]
    public function listByMonth(string $month, AdviceRepository $adviceRepository, ValidatorInterface $validator): JsonResponse
    {
        $month = Month::from($this->validatePathParameter($validator, 'month', $month, 12));

        return $this->json($adviceRepository->findByMonth($month), context: ['groups' => ['advice:read']]);
    }

    #[Route('/advice', name: 'advice_list_current_month', methods: ['GET'])]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'The advice for the current month, in the Europe/Paris time zone.',
        content: new OA\JsonContent(type: 'array', items: new OA\Items(ref: new Model(type: Advice::class, groups: ['advice:read']))),
    )]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, description: 'The token is missing, invalid or expired.')]
    public function listCurrentMonth(AdviceRepository $adviceRepository, ClockInterface $clock): JsonResponse
    {
        $month = Month::from((int) $clock->now()->format('n'));

        return $this->json($adviceRepository->findByMonth($month), context: ['groups' => ['advice:read']]);
    }

    #[Route('/advice', name: 'advice_create', methods: ['POST'])]
    #[IsGranted(Role::ADMIN->value)]
    #[OA\Response(
        response: Response::HTTP_CREATED,
        description: 'The advice is created.',
        content: new Model(type: Advice::class, groups: ['advice:read']),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'The request body is not valid JSON.')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, description: 'The token is missing, invalid or expired.')]
    #[OA\Response(response: Response::HTTP_FORBIDDEN, description: 'The user is not an administrator.')]
    #[OA\Response(response: Response::HTTP_UNSUPPORTED_MEDIA_TYPE, description: 'The request body is not JSON.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'A field is missing or not valid.')]
    public function create(#[MapRequestPayload] CreateAdvicePayload $payload, EntityManagerInterface $entityManager): JsonResponse
    {
        $advice = (new Advice())
            ->setContent(trim($payload->content))
            ->setMonths(self::toMonths($payload->months));
        $entityManager->persist($advice);
        $entityManager->flush();

        return $this->json($advice, Response::HTTP_CREATED, context: ['groups' => ['advice:read']]);
    }

    #[Route('/advice/{id}', name: 'advice_update', methods: ['PATCH'])]
    #[IsGranted(Role::ADMIN->value)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer', minimum: 1))]
    #[OA\Response(
        response: Response::HTTP_OK,
        description: 'The advice is updated. The fields that the request does not send keep their value.',
        content: new Model(type: Advice::class, groups: ['advice:read']),
    )]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'The id is not a positive integer, or the request body is not valid JSON.')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, description: 'The token is missing, invalid or expired.')]
    #[OA\Response(response: Response::HTTP_FORBIDDEN, description: 'The user is not an administrator.')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No advice has this id.')]
    #[OA\Response(response: Response::HTTP_UNSUPPORTED_MEDIA_TYPE, description: 'The request body is not JSON.')]
    #[OA\Response(response: Response::HTTP_UNPROCESSABLE_ENTITY, description: 'A field is not valid.')]
    public function update(
        string $id,
        #[MapRequestPayload] UpdateAdvicePayload $payload,
        AdviceRepository $adviceRepository,
        ValidatorInterface $validator,
        EntityManagerInterface $entityManager,
    ): JsonResponse {
        // The specifications ask for a partial update on PUT. PATCH is the HTTP method for a partial update (RFC 5789).
        $advice = $this->findAdvice($id, $adviceRepository, $validator);
        if (null !== $payload->content) {
            $advice->setContent(trim($payload->content));
        }
        if (null !== $payload->months) {
            $advice->setMonths(self::toMonths($payload->months));
        }
        $entityManager->flush();

        return $this->json($advice, context: ['groups' => ['advice:read']]);
    }

    #[Route('/advice/{id}', name: 'advice_delete', methods: ['DELETE'])]
    #[IsGranted(Role::ADMIN->value)]
    #[OA\Parameter(name: 'id', in: 'path', schema: new OA\Schema(type: 'integer', minimum: 1))]
    #[OA\Response(response: Response::HTTP_NO_CONTENT, description: 'The advice is deleted.')]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'The id is not a positive integer.')]
    #[OA\Response(response: Response::HTTP_UNAUTHORIZED, description: 'The token is missing, invalid or expired.')]
    #[OA\Response(response: Response::HTTP_FORBIDDEN, description: 'The user is not an administrator.')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'No advice has this id.')]
    public function delete(string $id, AdviceRepository $adviceRepository, ValidatorInterface $validator, EntityManagerInterface $entityManager): void
    {
        $entityManager->remove($this->findAdvice($id, $adviceRepository, $validator));
        $entityManager->flush();
    }

    /**
     * The advice is not resolved from the route, because the entity value resolver runs before #[IsGranted]:
     * a user who is not an administrator would get a 404 instead of a 403.
     */
    private function findAdvice(string $id, AdviceRepository $adviceRepository, ValidatorInterface $validator): Advice
    {
        $id = $this->validatePathParameter($validator, 'id', $id, self::MAX_ID);

        return $adviceRepository->find($id) ?? throw new NotFoundHttpException(\sprintf('The advice %d was not found.', $id));
    }

    private function validatePathParameter(ValidatorInterface $validator, string $name, string $value, int $max): int
    {
        $violations = $validator->startContext()
            ->atPath($name)
            ->validate($value, new Assert\Sequentially([new Assert\Type('digit'), new Assert\Range(min: 1, max: $max)]))
            ->getViolations();
        if (\count($violations) > 0) {
            throw new BadRequestHttpException((string) $violations, new ValidationFailedException($value, $violations));
        }

        return (int) $value;
    }

    /**
     * @param list<int> $months
     *
     * @return list<Month>
     */
    private static function toMonths(array $months): array
    {
        sort($months);

        return array_map(Month::from(...), $months);
    }
}
