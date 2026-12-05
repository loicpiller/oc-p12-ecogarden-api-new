<?php

namespace App\Controller;

use App\Dto\Weather;
use App\Entity\User;
use App\Service\WeatherProvider;
use Nelmio\ApiDocBundle\Attribute\Model;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\RateLimit;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[OA\Tag(name: 'Weather')]
#[RateLimit(
    'weather',
    key: static function (array $arguments, Request $request, self $controller): string {
        return $controller->getUser()?->getUserIdentifier() ?? throw new \LogicException('The weather routes require an authenticated user.');
    },
)]
#[OA\Response(response: Response::HTTP_UNAUTHORIZED, description: 'The token is missing, invalid or expired.')]
#[OA\Response(response: Response::HTTP_TOO_MANY_REQUESTS, description: 'Too many weather requests from this user. The Retry-After header gives the number of seconds to wait.')]
#[OA\Response(response: Response::HTTP_BAD_GATEWAY, description: 'OpenWeatherMap is unavailable or returned an error.')]
final class WeatherController extends AbstractController
{
    #[Route('/weather/{city}', name: 'weather_show_city', methods: ['GET'])]
    #[OA\Parameter(
        name: 'city',
        description: 'City name, without accents. When several cities have this name, the API uses the first one that OpenWeatherMap returns.',
        in: 'path',
        schema: new OA\Schema(type: 'string', maxLength: 255),
    )]
    #[OA\Response(response: Response::HTTP_OK, description: 'The current weather in the city.', content: new Model(type: Weather::class))]
    #[OA\Response(response: Response::HTTP_BAD_REQUEST, description: 'The city name is blank or longer than 255 characters.')]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'OpenWeatherMap does not know the city.')]
    public function showCity(string $city, WeatherProvider $weatherProvider, ValidatorInterface $validator): JsonResponse
    {
        $city = trim($city);
        $violations = $validator->startContext()
            ->atPath('city')
            ->validate($city, [new Assert\NotBlank(), new Assert\Length(max: 255)])
            ->getViolations();
        if (\count($violations) > 0) {
            throw new BadRequestHttpException((string) $violations, new ValidationFailedException($city, $violations));
        }

        return $this->showWeather($city, $weatherProvider);
    }

    #[Route('/weather', name: 'weather_show_user_city', methods: ['GET'])]
    #[OA\Response(response: Response::HTTP_OK, description: 'The current weather in the city of the user.', content: new Model(type: Weather::class))]
    #[OA\Response(response: Response::HTTP_NOT_FOUND, description: 'OpenWeatherMap does not know the city of the user.')]
    public function showUserCity(#[CurrentUser] User $user, WeatherProvider $weatherProvider): JsonResponse
    {
        $city = $user->getCity()?->getName() ?? throw new \LogicException('The user has no city.');

        return $this->showWeather($city, $weatherProvider);
    }

    private function showWeather(string $city, WeatherProvider $weatherProvider): JsonResponse
    {
        $weather = $weatherProvider->getWeather($city) ?? throw new NotFoundHttpException(\sprintf('The city "%s" was not found.', $city));

        return $this->json($weather);
    }
}
