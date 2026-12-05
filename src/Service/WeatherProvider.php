<?php

namespace App\Service;

use App\Dto\Weather;
use App\Exception\WeatherServiceException;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class WeatherProvider
{
    private const int LOCATION_LIFETIME = 30 * 24 * 3600;
    private const int UNKNOWN_CITY_LIFETIME = 3600;
    private const int WEATHER_LIFETIME = 600;

    public function __construct(
        #[Target('openweathermap.client')]
        private HttpClientInterface $client,
        #[Target('weather.cache')]
        private CacheInterface $cache,
    ) {
    }

    /**
     * Returns null when OpenWeatherMap does not know the city.
     *
     * @throws WeatherServiceException
     */
    public function getWeather(string $city): ?Weather
    {
        $location = $this->findLocation(trim($city));
        if (null === $location) {
            return null;
        }

        return $this->cache->get(
            'weather.'.hash('xxh128', $location['lat'].','.$location['lon']),
            function (ItemInterface $item) use ($location): Weather {
                $item->expiresAfter(self::WEATHER_LIFETIME);
                $data = $this->request('/data/2.5/weather', ['lat' => $location['lat'], 'lon' => $location['lon']]);

                return new Weather(
                    $location['name'],
                    self::string($data, 'weather', 0, 'description'),
                    self::float($data, 'main', 'temp'),
                    self::float($data, 'main', 'feels_like'),
                    self::int($data, 'main', 'humidity'),
                    self::float($data, 'wind', 'speed'),
                );
            },
        );
    }

    /**
     * @return array{name: string, lat: float, lon: float}|null
     */
    private function findLocation(string $city): ?array
    {
        return $this->cache->get(
            'location.'.hash('xxh128', mb_strtolower($city)),
            function (ItemInterface $item) use ($city): ?array {
                $results = $this->request('/geo/1.0/direct', ['q' => $city, 'limit' => 1]);
                if ([] === $results) {
                    $item->expiresAfter(self::UNKNOWN_CITY_LIFETIME);

                    return null;
                }

                $item->expiresAfter(self::LOCATION_LIFETIME);

                return [
                    'name' => self::string($results, 0, 'name'),
                    'lat' => self::float($results, 0, 'lat'),
                    'lon' => self::float($results, 0, 'lon'),
                ];
            },
        );
    }

    /**
     * @param string                          $path
     * @param array<string, string|int|float> $query
     *
     * @return array<mixed>
     */
    private function request(string $path, array $query): array
    {
        try {
            return $this->client->request('GET', $path, ['query' => $query])->toArray();
        } catch (ExceptionInterface $exception) {
            throw new WeatherServiceException('The weather service is unavailable.', previous: $exception);
        }
    }

    private static function string(mixed $data, int|string ...$path): string
    {
        $value = self::value($data, ...$path);
        if (!\is_string($value)) {
            throw self::unexpectedResponse($path);
        }

        return $value;
    }

    private static function float(mixed $data, int|string ...$path): float
    {
        $value = self::value($data, ...$path);
        if (!\is_int($value) && !\is_float($value)) {
            throw self::unexpectedResponse($path);
        }

        return $value;
    }

    private static function int(mixed $data, int|string ...$path): int
    {
        $value = self::value($data, ...$path);
        if (!\is_int($value)) {
            throw self::unexpectedResponse($path);
        }

        return $value;
    }

    private static function value(mixed $data, int|string ...$path): mixed
    {
        foreach ($path as $key) {
            if (!\is_array($data) || !\array_key_exists($key, $data)) {
                throw self::unexpectedResponse($path);
            }
            $data = $data[$key];
        }

        return $data;
    }

    /**
     * @param array<int|string> $path
     */
    private static function unexpectedResponse(array $path): WeatherServiceException
    {
        return new WeatherServiceException(\sprintf('The weather service response has no valid "%s" field.', implode('.', $path)));
    }
}
