<?php

namespace App\Dto;

use App\Enum\Role;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * The account keeps the value of each field that is null, that is, not sent in the request.
 */
final class UpdateUserPayload
{
    public function __construct(
        #[Assert\NotBlank(allowNull: true, normalizer: 'trim')]
        #[Assert\Length(max: 180)]
        public readonly ?string $login = null,
        #[Assert\NotBlank(allowNull: true)]
        #[Assert\Length(min: 8, max: PasswordHasherInterface::MAX_PASSWORD_LENGTH)]
        public readonly ?string $password = null,
        #[Assert\NotBlank(allowNull: true, normalizer: 'trim')]
        #[Assert\Length(max: 255)]
        public readonly ?string $city = null,
        public readonly ?Role $role = null,
    ) {
    }
}
