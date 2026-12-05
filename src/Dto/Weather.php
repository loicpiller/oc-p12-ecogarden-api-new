<?php

namespace App\Dto;

final readonly class Weather
{
    public function __construct(
        public string $city,
        public string $description,
        public float $temperature,
        public float $feelsLike,
        public int $humidity,
        public float $windSpeed,
    ) {
    }
}
