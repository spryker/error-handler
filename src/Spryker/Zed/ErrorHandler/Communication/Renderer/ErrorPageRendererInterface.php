<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\ErrorHandler\Communication\Renderer;

use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\HttpFoundation\Response;

interface ErrorPageRendererInterface
{
    /**
     * Renders the error page of the status code the exception carries, falling back to safe HTML
     * when the template cannot be rendered.
     */
    public function render(FlattenException $exception): Response;
}
