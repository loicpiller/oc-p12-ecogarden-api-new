<?php

namespace App\Security;

use App\Dto\AuthPayload;
use App\Entity\User;
use Lexik\Bundle\JWTAuthenticationBundle\Security\Http\Authentication\AuthenticationFailureHandler;
use Lexik\Bundle\JWTAuthenticationBundle\Security\Http\Authentication\AuthenticationSuccessHandler;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Credentials\PasswordCredentials;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Serializer\Exception\NotEncodableValueException;
use Symfony\Component\Serializer\Exception\PartialDenormalizationException;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Exception\ValidationFailedException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Replaces json_login on POST /auth, so that the request body gets the same errors as with #[MapRequestPayload]:
 * 415 for a format that is not JSON, 400 for invalid JSON and 422 for a missing or invalid field.
 * json_login returns 400 in all these cases.
 */
final class LoginAuthenticator extends AbstractAuthenticator
{
    public function __construct(
        private readonly SerializerInterface $serializer,
        private readonly ValidatorInterface $validator,
        private readonly AuthenticationSuccessHandler $successHandler,
        private readonly AuthenticationFailureHandler $failureHandler,
    ) {
    }

    public function supports(Request $request): bool
    {
        return 'auth' === $request->attributes->get('_route');
    }

    public function authenticate(Request $request): Passport
    {
        $payload = $this->mapPayload($request);

        return new Passport(new UserBadge(User::normalizeLogin($payload->login)), new PasswordCredentials($payload->password));
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): Response
    {
        return $this->successHandler->onAuthenticationSuccess($request, $token);
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        return $this->failureHandler->onAuthenticationFailure($request, $exception);
    }

    private function mapPayload(Request $request): AuthPayload
    {
        if ('json' !== $request->getContentTypeFormat()) {
            throw new UnsupportedMediaTypeHttpException('Unsupported format, expects "json".');
        }

        try {
            $payload = $this->serializer->deserialize($request->getContent(), AuthPayload::class, 'json', [
                DenormalizerInterface::COLLECT_DENORMALIZATION_ERRORS => true,
            ]);
        } catch (NotEncodableValueException $exception) {
            throw new BadRequestHttpException('Request payload contains invalid "json" data.', $exception);
        } catch (PartialDenormalizationException $exception) {
            throw new UnprocessableEntityHttpException(implode("\n", array_map(static fn ($error) => $error->getMessage(), $exception->getNotNormalizableValueErrors())), $exception);
        }

        $violations = $this->validator->validate($payload);
        if (\count($violations) > 0) {
            throw new UnprocessableEntityHttpException((string) $violations, new ValidationFailedException($payload, $violations));
        }

        return $payload;
    }
}
