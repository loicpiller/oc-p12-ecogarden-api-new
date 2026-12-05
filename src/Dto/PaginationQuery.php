<?php

namespace App\Dto;

use Symfony\Component\Validator\Constraints as Assert;

final class PaginationQuery
{
    public function __construct(
        // The maximum keeps the offset of the SQL query within the range of a PHP integer.
        #[Assert\Range(min: 1, max: 2147483647)]
        public readonly int $page = 1,
        #[Assert\Range(min: 1, max: 100)]
        public readonly int $limit = 20,
    ) {
    }
}
