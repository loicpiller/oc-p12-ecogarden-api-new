<?php

namespace App\Controller;

use App\Entity\Advice;
use App\Enum\Month;
use App\Repository\AdviceRepository;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[OA\Tag(name: 'Advice')]
final class AdviceController extends AbstractController
{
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
        $violations = $validator->startContext()
            ->atPath('month')
            ->validate($month, new Assert\Sequentially([new Assert\Type('digit'), new Assert\Range(min: 1, max: 12)]))
            ->getViolations();
        if (\count($violations) > 0) {
            throw new BadRequestHttpException((string) $violations, new ValidationFailedException($month, $violations));
        }

        return $this->json($adviceRepository->findByMonth(Month::from((int) $month)), context: ['groups' => ['advice:read']]);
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
}
