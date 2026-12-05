<?php

namespace App\Dto;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

#[OA\Schema(required: ['login', 'password'])]
final class AuthPayload
{
    public function __construct(
        #[Assert\NotBlank]
        public readonly string $login = '',
        #[Assert\NotBlank]
        public readonly string $password = '',
    ) {
    }
}
