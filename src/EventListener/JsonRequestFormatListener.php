<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * Sets the request format to JSON, so that the serializer error renderer returns errors as JSON.
 *
 * The priority is higher than the priority of the RouterListener (32), so 404 and 405 errors are also in JSON.
 */
#[AsEventListener(priority: 64)]
final class JsonRequestFormatListener
{
    public function __invoke(RequestEvent $event): void
    {
        $event->getRequest()->setRequestFormat('json');
    }
}
