<?php

namespace App\Dto;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Constraints as Assert;

#[OA\Schema(required: ['content', 'months'])]
final class CreateAdvicePayload
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        #[Assert\Length(max: 1000)]
        public readonly string $content = '',
        /** @var list<int> */
        #[Assert\Count(min: 1)]
        #[Assert\Unique]
        #[Assert\All([new Assert\Range(min: 1, max: 12)])]
        public readonly array $months = [],
    ) {
    }
}
