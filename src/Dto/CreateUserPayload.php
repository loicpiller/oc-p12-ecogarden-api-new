<?php

namespace App\Dto;

use OpenApi\Attributes as OA;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The default values give a "not blank" error, instead of a type error, when a field is missing.
 */
#[OA\Schema(required: ['login', 'password', 'city'])]
final class CreateUserPayload
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 180)]
        public readonly string $login = '',
        // The password hasher refuses longer passwords with an exception.
        #[Assert\NotBlank]
        #[Assert\Length(min: 8, max: PasswordHasherInterface::MAX_PASSWORD_LENGTH)]
        public readonly string $password = '',
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 255)]
        public readonly string $city = '',
    ) {
    }
}
