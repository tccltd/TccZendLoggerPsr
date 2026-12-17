<?php

namespace TccZendLoggerPsr\Factory;

use TccZendLoggerPsr\Log\ChannelLoggerBuilder;
use Zend\ServiceManager\AbstractFactoryInterface;
use Zend\ServiceManager\ServiceLocatorInterface;

/**
 * Creates 'tcc_logger.<channel>' services, e.g. $sm->get('tcc_logger.sms'), from the 'tcc_logger' channels config.
 * A channel the config doesn't define gets a logger that discards everything.
 */
class ChannelLoggerAbstractFactory implements AbstractFactoryInterface
{
    const PREFIX = 'tcc_logger.';

    public function canCreateServiceWithName(ServiceLocatorInterface $sl, $name, $requestedName)
    {
        return strpos($requestedName, static::PREFIX) === 0 && strlen($requestedName) > strlen(static::PREFIX);
    }

    public function createServiceWithName(ServiceLocatorInterface $sl, $name, $requestedName)
    {
        $config = $sl->get('config');
        $config = isset($config['tcc_logger']) ? $config['tcc_logger'] : [];

        return (new ChannelLoggerBuilder($config))->build(substr($requestedName, strlen(static::PREFIX)));
    }
}
