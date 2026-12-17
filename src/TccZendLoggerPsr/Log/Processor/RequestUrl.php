<?php

namespace TccZendLoggerPsr\Log\Processor;

use Zend\Log\Processor\ProcessorInterface;

/**
 * Adds the request's method and URL to each line's extra data ('url'), so a logged notice or error says which page
 * it came from. Nothing is added when running from the command line.
 */
class RequestUrl implements ProcessorInterface
{
    public function process(array $event)
    {
        if (isset($event['extra']['url']) || !isset($_SERVER['REQUEST_URI'])) {
            return $event;
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host   = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : '';
        $method = isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] . ' ' : '';

        if (!isset($event['extra']) || !is_array($event['extra'])) {
            $event['extra'] = [];
        }
        $event['extra']['url'] = $method . $scheme . '://' . $host . $_SERVER['REQUEST_URI'];

        return $event;
    }
}
