<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\ErrorHandler\Communication\Resolver;

use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * @SuppressWarnings("PHPMD.UndefinedVariable") PHPMD 2.x flags static property reads as undefined variables; fixed in PHPMD 3.x.
 */
class ErrorPageResponseResolver implements ErrorPageResponseResolverInterface
{
    /**
     * The status codes the error handler renders itself, so no response is built for them here.
     *
     * @var list<int>
     */
    protected const array STATUS_CODES_RENDERED_BY_ERROR_HANDLER = [
        Response::HTTP_INTERNAL_SERVER_ERROR,
        Response::HTTP_NOT_FOUND,
        Response::HTTP_FORBIDDEN,
    ];

    /**
     * @param array<\Spryker\Zed\ErrorHandlerExtension\Dependency\Plugin\ExceptionHandlerStrategyPluginInterface> $exceptionHandlerStrategyPlugins
     */
    public function __construct(protected array $exceptionHandlerStrategyPlugins)
    {
    }

    public function resolveResponse(ExceptionEvent $event): ?Response
    {
        $exception = $event->getThrowable();

        foreach ($this->exceptionHandlerStrategyPlugins as $exceptionHandlerStrategyPlugin) {
            if (!$exceptionHandlerStrategyPlugin->canHandle($exception)) {
                continue;
            }

            return $exceptionHandlerStrategyPlugin->handleException(FlattenException::createFromThrowable($exception));
        }

        if ($event->hasResponse()) {
            return null;
        }

        $statusCode = Response::HTTP_INTERNAL_SERVER_ERROR;
        if ($exception instanceof HttpExceptionInterface) {
            $statusCode = $exception->getStatusCode();
        }

        if (in_array($statusCode, static::STATUS_CODES_RENDERED_BY_ERROR_HANDLER, true)) {
            return null;
        }

        if ($statusCode >= 400 && isset(Response::$statusTexts[$statusCode])) {
            return new Response($statusCode . ' ' . Response::$statusTexts[$statusCode], $statusCode);
        }

        return null;
    }
}
