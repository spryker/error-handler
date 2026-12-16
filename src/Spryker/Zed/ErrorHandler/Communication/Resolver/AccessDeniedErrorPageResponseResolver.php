<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\ErrorHandler\Communication\Resolver;

use Spryker\Zed\ErrorHandler\Communication\Renderer\ErrorPageRendererInterface;
use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class AccessDeniedErrorPageResponseResolver implements ErrorPageResponseResolverInterface
{
    protected const int STATUS_CODE_ACCESS_DENIED = Response::HTTP_FORBIDDEN;

    public function __construct(protected ErrorPageRendererInterface $errorPageRenderer)
    {
    }

    public function resolveResponse(ExceptionEvent $event): ?Response
    {
        $exception = $event->getThrowable();

        if (!$exception instanceof HttpExceptionInterface) {
            return null;
        }

        if ($exception->getStatusCode() !== static::STATUS_CODE_ACCESS_DENIED) {
            return null;
        }

        return $this->errorPageRenderer->render(FlattenException::createFromThrowable($exception));
    }
}
