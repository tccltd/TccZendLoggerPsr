<?php

namespace TccZendLoggerPsr\Log;

use Psr\Log\LoggerInterface as PsrLoggerInterface;
use Zend\Log\Logger as ZendLogger;

class Logger implements PsrLoggerInterface
{
    protected $logger;

    /**
     * @param ZendLogger|array|null $options A Zend logger to wrap, or the options to create one.
     */
    public function __construct($options = null)
    {
        $this->logger = $options instanceof ZendLogger ? $options : new ZendLogger($options);
    }

    /**
     * The wrapped Zend logger, e.g. for ZendLogger::registerErrorHandler().
     *
     * @return ZendLogger
     */
    public function getZendLogger()
    {
        return $this->logger;
    }

    public function __call($function, $args)
    {
        return call_user_func_array(array($this->logger, $function), $args);
    }

    public function emergency($message, array $context = array())
    {
        return $this->logger->emerg($message, $context);
    }

    public function alert($message, array $context = array())
    {
        return $this->logger->alert($message, $context);;
    }

    public function critical($message, array $context = array())
    {
        return $this->logger->crit($message, $context);
    }

    public function error($message, array $context = array())
    {
        return $this->logger->err($message, $context);
    }

    public function warning($message, array $context = array())
    {
        return $this->logger->warn($message, $context);
    }

    public function notice($message, array $context = array())
    {
        return $this->logger->notice($message, $context);
    }

    public function info($message, array $context = array())
    {
        return $this->logger->info($message, $context);
    }

    public function debug($message, array $context = array())
    {
        return $this->logger->debug($message, $context);
    }

    public function log($level, $message, array $context = array())
    {
        // PSR-3 levels are names ('error'); Zend wants its priority numbers.
        return $this->logger->log(ChannelLoggerBuilder::priority($level), $message, $context);
    }
}
