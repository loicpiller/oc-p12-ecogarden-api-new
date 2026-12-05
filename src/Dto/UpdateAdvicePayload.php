<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * A null field is a field that the request does not send: the advice keeps its value.
 */
final class UpdateAdvicePayload
{
    public function __construct(
        #[Assert\NotBlank(allowNull: true, normalizer: 'trim')]
        #[Assert\Length(max: 1000)]
        public readonly ?string $content = null,
        /** @var list<int>|null */
        #[Assert\Count(min: 1)]
        #[Assert\Unique]
        #[Assert\All([new Assert\Range(min: 1, max: 12)])]
        public readonly ?array $months = null,
    ) {
    }
}
