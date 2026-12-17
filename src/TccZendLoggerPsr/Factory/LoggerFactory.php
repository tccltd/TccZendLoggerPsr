<?php

namespace TccZendLoggerPsr\Factory;

use TccZendLoggerPsr\Log\ChannelLoggerBuilder;
use Zend\ServiceManager\FactoryInterface;
use Zend\ServiceManager\ServiceLocatorInterface;

/**
 * 'tcc_logger': the application's main log, the 'app' channel. Other channels are 'tcc_logger.<channel>'
 * (see ChannelLoggerAbstractFactory).
 */
class LoggerFactory implements FactoryInterface
{
    public function createService(ServiceLocatorInterface $sl)
    {
        $config = $sl->get('config');
        $config = isset($config['tcc_logger']) ? $config['tcc_logger'] : [];

        return (new ChannelLoggerBuilder($config))->build(ChannelLoggerBuilder::DEFAULT_CHANNEL);
    }
}
