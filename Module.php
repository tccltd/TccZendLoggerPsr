<?php

namespace TccZendLoggerPsr;

use Zend\ModuleManager\Feature\AutoloaderProviderInterface;
use Zend\ModuleManager\Feature\ServiceProviderInterface;

class Module implements AutoloaderProviderInterface, ServiceProviderInterface
{
    public function getServiceConfig() {
        return [
            'factories' => [
                // The main log, the 'app' channel.
                'tcc_logger' => 'TccZendLoggerPsr\Factory\LoggerFactory'
            ],
            'abstract_factories' => [
                // Any other channel: 'tcc_logger.<channel>'.
                'TccZendLoggerPsr\Factory\ChannelLoggerAbstractFactory',
            ],
        ];
    }

    public function getAutoloaderConfig()
    {
        return array(
            'Zend\Loader\ClassMapAutoloader' => array(
                __DIR__ . '/autoload_classmap.php',
            ),
        );
    }
}
