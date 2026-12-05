<?php

namespace App\EventListener;

use Lexik\Bundle\JWTAuthenticationBundle\Event\AuthenticationFailureEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Lexik\Bundle\JWTAuthenticationBundle\Response\JWTAuthenticationFailureResponse;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\ErrorHandler\ErrorRenderer\ErrorRendererInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;
use Symfony\Component\Security\Core\Exception\TooManyLoginAttemptsAuthenticationException;

/**
 * Renders the authentication errors of LexikJWTAuthenticationBundle like the other errors of the API.
 *
 * The bundle returns {"code", "message"}, while Symfony returns a problem details object (RFC 9457).
 */
#[AsEventListener(event: Events::AUTHENTICATION_FAILURE)]
#[AsEventListener(event: Events::JWT_INVALID)]
#[AsEventListener(event: Events::JWT_NOT_FOUND)]
#[AsEventListener(event: Events::JWT_EXPIRED)]
final class AuthenticationFailureResponseListener
{
    public function __construct(
        #[Autowire(service: 'error_renderer')]
        private readonly ErrorRendererInterface $errorRenderer,
    ) {
    }

    public function __invoke(AuthenticationFailureEvent $event): void
    {
        $response = $event->getResponse();
        if (null === $response) {
            return;
        }

        $message = $response instanceof JWTAuthenticationFailureResponse ? $response->getMessage() : '';
        $authenticationException = $event->getException();

        // The bundle returns 401 for every authentication failure, including the login throttling.
        if ($authenticationException instanceof TooManyLoginAttemptsAuthenticationException) {
            $exception = new TooManyRequestsHttpException($this->getRetryAfter($authenticationException), $message, $authenticationException);
        } else {
            $headers = array_filter(['WWW-Authenticate' => $response->headers->get('WWW-Authenticate')]);
            $exception = HttpException::fromStatusCode($response->getStatusCode(), $message, $authenticationException, $headers);
        }

        $error = $this->errorRenderer->render($exception);
        $event->setResponse(new Response($error->getAsString(), $error->getStatusCode(), $error->getHeaders()));
    }

    /**
     * The exception gives the waiting time in minutes, rounded up, and Retry-After expects seconds.
     */
    private function getRetryAfter(TooManyLoginAttemptsAuthenticationException $exception): ?int
    {
        $minutes = $exception->getMessageData()['%minutes%'] ?? null;

        return \is_int($minutes) ? $minutes * 60 : null;
    }
}
