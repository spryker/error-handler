<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\ErrorHandler\Communication\Renderer;

use Spryker\Shared\Log\LoggerTrait;
use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use Twig\Environment;

class ErrorPageRenderer implements ErrorPageRendererInterface
{
    use LoggerTrait;

    protected const string TEMPLATE_NAME_PATTERN = '@ErrorHandler/Error/error%d.twig';

    protected const string DEFAULT_ERROR_MESSAGE = 'An error occurred';

    public function __construct(protected Environment $twig)
    {
    }

    public function render(FlattenException $exception): Response
    {
        $statusCode = $exception->getStatusCode();
        $variables = [
            'error' => $exception->getMessage(),
            'errorCode' => $statusCode,
            'hideUserMenu' => true,
        ];

        try {
            $content = $this->twig->render(sprintf(static::TEMPLATE_NAME_PATTERN, $statusCode), $variables);
        } catch (Throwable $e) {
            $this->getLogger()->error($e->getMessage(), ['exception' => $e]);
            $content = $this->renderSafeHtmlFallback($statusCode, $variables['error']);
        }

        return new Response($content, $statusCode);
    }

    protected function renderSafeHtmlFallback(int $statusCode, ?string $errorMessage): string
    {
        $safeErrorMessage = htmlspecialchars($errorMessage ?? static::DEFAULT_ERROR_MESSAGE, ENT_QUOTES, 'UTF-8');

        return sprintf(
            '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Error %d</title>
    <style>
        body { font-family: sans-serif; margin: 50px; text-align: center; }
        h1 { color: #333; }
        p { color: #666; }
    </style>
</head>
<body>
    <h1>Error %d</h1>
    <p>%s</p>
</body>
</html>',
            $statusCode,
            $statusCode,
            $safeErrorMessage,
        );
    }
}
