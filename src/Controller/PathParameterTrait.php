<?php

namespace App\Controller;

use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

trait PathParameterTrait
{
    // The id columns are PostgreSQL integers: a larger id makes the query fail.
    private const MAX_ID = 2147483647;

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
}
