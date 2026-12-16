<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

declare(strict_types = 1);

namespace SprykerTest\Zed\ErrorHandler\Communication\Plugin\EventDispatcher;

use Codeception\Test\Unit;
use RuntimeException;
use Spryker\Shared\EventDispatcher\EventDispatcher;
use Spryker\Zed\ErrorHandler\Communication\ErrorHandlerCommunicationFactory;
use Spryker\Zed\ErrorHandler\Communication\Plugin\EventDispatcher\ErrorPageEventDispatcherPlugin;
use Spryker\Zed\ErrorHandler\Communication\Plugin\ExceptionHandler\SubRequestExceptionHandlerStrategyPlugin;
use Spryker\Zed\ErrorHandler\ErrorHandlerConfig;
use Spryker\Zed\ErrorHandler\ErrorHandlerDependencyProvider;
use Spryker\Zed\ErrorHandlerExtension\Dependency\Plugin\ExceptionHandlerStrategyPluginInterface;
use Spryker\Zed\Kernel\Container;
use Symfony\Component\ErrorHandler\Exception\FlattenException;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Throwable;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group ErrorHandler
 * @group Communication
 * @group Plugin
 * @group EventDispatcher
 * @group ErrorPageEventDispatcherPluginTest
 * Add your own group annotations below this line
 */
class ErrorPageEventDispatcherPluginTest extends Unit
{
    protected const string TWIG_NAMESPACE = 'ErrorHandler';

    protected const string PRESENTATION_DIRECTORY = '/../../../../../../../src/Spryker/Zed/ErrorHandler/Presentation';

    /**
     * The priority Symfony's security firewall registers its own exception listener with.
     *
     * @uses \Symfony\Component\Security\Http\Firewall\ExceptionListener::register()
     */
    protected const int SECURITY_FIREWALL_LISTENER_PRIORITY = 1;

    /**
     * Above the priority this plugin registers its first listener with.
     *
     * @uses \Spryker\Zed\ErrorHandler\Communication\Plugin\EventDispatcher\ErrorPageEventDispatcherPlugin::PRIORITY
     */
    protected const int EARLIER_LISTENER_PRIORITY = 100;

    protected const string ACCESS_DENIED_MESSAGE = 'Access Denied.';

    protected const string LOGIN_PATH = '/security-gui/login';

    protected const string PROJECT_PLUGIN_CONTENT = 'Rendered by the project strategy plugin.';

    protected const string EARLIER_LISTENER_CONTENT = 'Set by a listener that ran earlier.';

    public function testRendersNotFoundPageForAnUnknownRoute(): void
    {
        // Arrange
        $eventDispatcher = $this->createEventDispatcherWithPlugin();
        $event = $this->createExceptionEvent(new NotFoundHttpException('No route found.'));

        // Act
        $eventDispatcher->dispatch($event, KernelEvents::EXCEPTION);

        // Assert
        $this->assertTrue($event->hasResponse());
        $this->assertSame(Response::HTTP_NOT_FOUND, $event->getResponse()->getStatusCode());
    }

    /**
     * The listener below the firewall renders a denial the application threw itself, which the
     * listener above the firewall leaves alone so that the firewall keeps its say.
     */
    public function testRendersForbiddenPageForAnAccessDeniedHttpException(): void
    {
        // Arrange
        $eventDispatcher = $this->createEventDispatcherWithPlugin();
        $event = $this->createExceptionEvent(new AccessDeniedHttpException(static::ACCESS_DENIED_MESSAGE));

        // Act
        $eventDispatcher->dispatch($event, KernelEvents::EXCEPTION);

        // Assert
        $this->assertTrue($event->hasResponse());
        $this->assertSame(Response::HTTP_FORBIDDEN, $event->getResponse()->getStatusCode());
    }

    /**
     * The firewall replaces a security AccessDeniedException with a 403 AccessDeniedHttpException and
     * then leaves the event without a response when its AccessDeniedHandler returns null.
     */
    public function testRendersForbiddenPageForADenialTheSecurityFirewallMapped(): void
    {
        // Arrange
        $eventDispatcher = $this->createEventDispatcherWithPlugin();
        $this->addSecurityFirewallListener($eventDispatcher, null);
        $event = $this->createExceptionEvent(new RuntimeException(static::ACCESS_DENIED_MESSAGE));

        // Act
        $eventDispatcher->dispatch($event, KernelEvents::EXCEPTION);

        // Assert
        $this->assertTrue($event->hasResponse());
        $this->assertSame(Response::HTTP_FORBIDDEN, $event->getResponse()->getStatusCode());
    }

    /**
     * A token that is not fully authenticated is redirected to the login page by the firewall, so the
     * error page must not replace that redirect with a 403 page.
     */
    public function testKeepsTheResponseTheSecurityFirewallAlreadySet(): void
    {
        // Arrange
        $eventDispatcher = $this->createEventDispatcherWithPlugin();
        $redirectResponse = new RedirectResponse(static::LOGIN_PATH);
        $this->addSecurityFirewallListener($eventDispatcher, $redirectResponse);
        $event = $this->createExceptionEvent(new RuntimeException(static::ACCESS_DENIED_MESSAGE));

        // Act
        $eventDispatcher->dispatch($event, KernelEvents::EXCEPTION);

        // Assert
        $this->assertSame($redirectResponse, $event->getResponse());
    }

    /**
     * A security denial reaches the listener above the firewall before the firewall mapped it, so it
     * carries no status code and is scored 500. That listener must leave it alone and let the firewall
     * run, and an exception the firewall does not map stays with the error handler.
     */
    public function testLeavesAnUnmappedSecurityDenialToTheFirewallListener(): void
    {
        // Arrange
        $eventDispatcher = $this->createEventDispatcherWithPlugin();

        $hasFirewallListenerRun = false;
        $eventDispatcher->addListener(
            KernelEvents::EXCEPTION,
            function () use (&$hasFirewallListenerRun): void {
                $hasFirewallListenerRun = true;
            },
            static::SECURITY_FIREWALL_LISTENER_PRIORITY,
        );
        $event = $this->createExceptionEvent(new RuntimeException(static::ACCESS_DENIED_MESSAGE));

        // Act
        $eventDispatcher->dispatch($event, KernelEvents::EXCEPTION);

        // Assert
        $this->assertTrue($hasFirewallListenerRun);
        $this->assertFalse($event->hasResponse());
    }

    /**
     * A project strategy plugin keeps deciding the response on the listener above the firewall and
     * keeps stopping propagation, so the listener below never renders the forbidden page.
     */
    public function testProjectStrategyPluginStillAnswersFirst(): void
    {
        // Arrange
        $projectResponse = new Response(static::PROJECT_PLUGIN_CONTENT, Response::HTTP_FORBIDDEN);
        $eventDispatcher = $this->createEventDispatcherWithPlugin(
            $this->createStrategyPluginHandlingEverything($projectResponse),
        );
        $event = $this->createExceptionEvent(new AccessDeniedHttpException(static::ACCESS_DENIED_MESSAGE));

        // Act
        $eventDispatcher->dispatch($event, KernelEvents::EXCEPTION);

        // Assert
        $this->assertSame($projectResponse, $event->getResponse());
    }

    /**
     * No strategy plugin handles a 405 and the error handler does not render it either, so the
     * listener builds the generic response itself.
     */
    public function testBuildsGenericResponseForAStatusCodeNoStrategyPluginHandles(): void
    {
        // Arrange
        $eventDispatcher = $this->createEventDispatcherWithPlugin();
        $event = $this->createExceptionEvent(new HttpException(Response::HTTP_METHOD_NOT_ALLOWED, 'Method not allowed.'));

        // Act
        $eventDispatcher->dispatch($event, KernelEvents::EXCEPTION);

        // Assert
        $this->assertTrue($event->hasResponse());
        $this->assertSame(Response::HTTP_METHOD_NOT_ALLOWED, $event->getResponse()->getStatusCode());
    }

    /**
     * The generic response is built only when nothing answered yet, so a response a listener above
     * already set is kept instead of being replaced.
     */
    public function testKeepsTheResponseAListenerAboveAlreadySet(): void
    {
        // Arrange
        $eventDispatcher = $this->createEventDispatcherWithPlugin();

        $earlierResponse = new Response(static::EARLIER_LISTENER_CONTENT, Response::HTTP_OK);
        $eventDispatcher->addListener(
            KernelEvents::EXCEPTION,
            function (ExceptionEvent $event) use ($earlierResponse): void {
                $event->setResponse($earlierResponse);
            },
            static::EARLIER_LISTENER_PRIORITY,
        );
        $event = $this->createExceptionEvent(new HttpException(Response::HTTP_METHOD_NOT_ALLOWED, 'Method not allowed.'));

        // Act
        $eventDispatcher->dispatch($event, KernelEvents::EXCEPTION);

        // Assert
        $this->assertSame($earlierResponse, $event->getResponse());
    }

    protected function createEventDispatcherWithPlugin(?ExceptionHandlerStrategyPluginInterface $strategyPlugin = null): EventDispatcher
    {
        $plugin = new ErrorPageEventDispatcherPlugin();
        $plugin->setFactory($this->createCommunicationFactory($strategyPlugin));

        $eventDispatcher = new EventDispatcher();
        $plugin->extend($eventDispatcher, new Container());

        return $eventDispatcher;
    }

    protected function createCommunicationFactory(?ExceptionHandlerStrategyPluginInterface $strategyPlugin = null): ErrorHandlerCommunicationFactory
    {
        $subRequestExceptionHandlerStrategyPlugin = new SubRequestExceptionHandlerStrategyPlugin();
        $subRequestExceptionHandlerStrategyPlugin->setConfig(new ErrorHandlerConfig());

        $strategyPlugins = [$subRequestExceptionHandlerStrategyPlugin];
        if ($strategyPlugin !== null) {
            array_unshift($strategyPlugins, $strategyPlugin);
        }

        $container = new Container();
        $container->set(ErrorHandlerDependencyProvider::SERVICE_TWIG, $this->createTwigEnvironment());
        $container->set(ErrorHandlerDependencyProvider::PLUGINS_EXCEPTION_HANDLER, $strategyPlugins);

        $factory = new ErrorHandlerCommunicationFactory();
        $factory->setContainer($container);
        $subRequestExceptionHandlerStrategyPlugin->setFactory($factory);

        return $factory;
    }

    protected function createStrategyPluginHandlingEverything(Response $response): ExceptionHandlerStrategyPluginInterface
    {
        return new class ($response) implements ExceptionHandlerStrategyPluginInterface {
            public function __construct(protected Response $response)
            {
            }

            public function canHandle(Throwable $exception): bool
            {
                return true;
            }

            public function handleException(FlattenException $exception): Response
            {
                return $this->response;
            }
        };
    }

    protected function createTwigEnvironment(): Environment
    {
        $loader = new FilesystemLoader();
        $loader->addPath(__DIR__ . static::PRESENTATION_DIRECTORY, static::TWIG_NAMESPACE);

        $twig = new Environment($loader);
        $twig->addFilter(new TwigFilter('trans', fn (string $message): string => $message));
        $twig->addGlobal('app', ['locale' => 'en_US']);

        return $twig;
    }

    protected function addSecurityFirewallListener(EventDispatcher $eventDispatcher, ?Response $response): void
    {
        $eventDispatcher->addListener(
            KernelEvents::EXCEPTION,
            function (ExceptionEvent $event) use ($response): void {
                $event->setThrowable(new AccessDeniedHttpException($event->getThrowable()->getMessage()));

                if ($response !== null) {
                    $event->setResponse($response);
                }
            },
            static::SECURITY_FIREWALL_LISTENER_PRIORITY,
        );
    }

    protected function createExceptionEvent(Throwable $exception): ExceptionEvent
    {
        return new ExceptionEvent(
            $this->createMock(HttpKernelInterface::class),
            Request::create('/dashboard-merchant-portal-gui/dashboard'),
            HttpKernelInterface::MAIN_REQUEST,
            $exception,
        );
    }
}
