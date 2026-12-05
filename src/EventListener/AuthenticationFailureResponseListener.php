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
        $headers = array_filter(['WWW-Authenticate' => $response->headers->get('WWW-Authenticate')]);
        $exception = HttpException::fromStatusCode($response->getStatusCode(), $message, $event->getException(), $headers);

        $error = $this->errorRenderer->render($exception);
        $event->setResponse(new Response($error->getAsString(), $error->getStatusCode(), $error->getHeaders()));
    }
}
