<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\ErrorHandler\Communication\Plugin\EventDispatcher;

use Spryker\Service\Container\ContainerInterface;
use Spryker\Shared\EventDispatcher\EventDispatcherInterface;
use Spryker\Shared\EventDispatcherExtension\Dependency\Plugin\EventDispatcherPluginInterface;
use Spryker\Zed\Kernel\Communication\AbstractPlugin;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * @method \Spryker\Zed\ErrorHandler\Communication\ErrorHandlerCommunicationFactory getFactory()
 * @method \Spryker\Zed\ErrorHandler\ErrorHandlerConfig getConfig()
 */
class ErrorPageEventDispatcherPlugin extends AbstractPlugin implements EventDispatcherPluginInterface
{
    /**
     * @var int
     */
    protected const PRIORITY = 50;

    /**
     * Below the priority Symfony's security firewall registers its own exception listener with, so a
     * security denial is seen as the 403 the firewall maps it to and not as the exception it threw.
     *
     * @uses \Symfony\Component\Security\Http\Firewall\ExceptionListener::register()
     */
    protected const int PRIORITY_AFTER_SECURITY_FIREWALL = -10;

    /**
     * {@inheritDoc}
     * - Adds a listener for the {@link \Symfony\Component\HttpKernel\KernelEvents::EXCEPTION} event.
     * - Executes {@link \SprykerShop\Yves\ErrorPageExtension\Dependency\Plugin\ExceptionHandlerPluginInterface} which is able to handle the current status code.
     * - Adds a second listener for the same event below Symfony's security firewall listener, which renders the access denied page.
     * - Leaves a response a listener above already set untouched, so a redirect to the login page survives.
     *
     * @api
     *
     * @param \Spryker\Shared\EventDispatcher\EventDispatcherInterface $eventDispatcher
     * @param \Spryker\Service\Container\ContainerInterface $container
     *
     * @return \Spryker\Shared\EventDispatcher\EventDispatcherInterface
     */
    public function extend(EventDispatcherInterface $eventDispatcher, ContainerInterface $container): EventDispatcherInterface
    {
        $eventDispatcher->addListener(KernelEvents::EXCEPTION, function (ExceptionEvent $event) {
            $this->onKernelException($event);
        }, static::PRIORITY);

        $eventDispatcher->addListener(KernelEvents::EXCEPTION, function (ExceptionEvent $event) {
            $this->onAccessDenied($event);
        }, static::PRIORITY_AFTER_SECURITY_FIREWALL);

        return $eventDispatcher;
    }

    protected function onKernelException(ExceptionEvent $event): void
    {
        $response = $this->getFactory()
            ->createErrorPageResponseResolver()
            ->resolveResponse($event);

        if ($response === null) {
            return;
        }

        $event->setResponse($response);
        $event->stopPropagation();
    }

    protected function onAccessDenied(ExceptionEvent $event): void
    {
        if ($event->hasResponse()) {
            return;
        }

        $response = $this->getFactory()
            ->createAccessDeniedErrorPageResponseResolver()
            ->resolveResponse($event);

        if ($response === null) {
            return;
        }

        $event->setResponse($response);
        $event->stopPropagation();
    }
}
