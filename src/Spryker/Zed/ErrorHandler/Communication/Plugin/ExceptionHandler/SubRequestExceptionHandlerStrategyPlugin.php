<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\ErrorHandler\Communication\Plugin\ExceptionHandler;

use Spryker\Zed\ErrorHandlerExtension\Dependency\Plugin\ExceptionHandlerStrategyPluginInterface;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * @method \Spryker\Zed\ErrorHandler\Communication\ErrorHandlerCommunicationFactory getFactory()
 * @method \Spryker\Zed\ErrorHandler\ErrorHandlerConfig getConfig()
 */
class SubRequestExceptionHandlerStrategyPlugin extends AbstractPlugin implements ExceptionHandlerStrategyPluginInterface
{
    /**
     * {@inheritDoc}
     * - Checks if the exception can be handled using statusCode, which we compare with the list of valid status codes.
     *
     * @api
     *
     * @param \Throwable $exception
     *
     * @return bool
     */
    public function canHandle(Throwable $exception): bool
    {
        $statusCode = Response::HTTP_INTERNAL_SERVER_ERROR;
        if ($exception instanceof HttpExceptionInterface) {
            $statusCode = $exception->getStatusCode();
        }

        return in_array($statusCode, $this->getConfig()->getValidSubRequestExceptionStatusCodes(), true);
    }

    /**
     * {@inheritDoc}
     * - Renders error page directly using Twig instead of creating a sub-request.
     * - Provides safe fallback HTML if template rendering fails completely.
     *
     * @api
     *
     * @param \Symfony\Component\ErrorHandler\Exception\FlattenException $exception
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function handleException(FlattenException $exception): Response
    {
        return $this->getFactory()->createErrorPageRenderer()->render($exception);
    }
}
