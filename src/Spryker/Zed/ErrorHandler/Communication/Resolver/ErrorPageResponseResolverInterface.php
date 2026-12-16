<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\ErrorHandler\Communication\Resolver;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;

interface ErrorPageResponseResolverInterface
{
    /**
     * Returns null when no error page is rendered for the exception and the error handler takes over.
     */
    public function resolveResponse(ExceptionEvent $event): ?Response;
}
