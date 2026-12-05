<?php

namespace App\Dto;

use App\Enum\Role;
use Symfony\Component\PasswordHasher\PasswordHasherInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A null field is a field that the request does not send: the account keeps its value.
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
