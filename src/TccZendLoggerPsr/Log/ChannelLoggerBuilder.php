<?php

namespace TccZendLoggerPsr\Log;

use TccZendLoggerPsr\Log\Processor\RequestUrl;
use TccZendLoggerPsr\Log\Writer\HeldLinesWriter;
use Zend\Log\Filter\Priority;
use Zend\Log\Formatter\Simple;
use Zend\Log\Logger as ZendLogger;
use Zend\Log\Processor\PsrPlaceholder;
use Zend\Log\Processor\RequestId;
use Zend\Log\Writer\Noop;
use Zend\Log\Writer\Stream;

/**
 * Builds the logger for one named channel from the 'tcc_logger' config:
 *
 *     'tcc_logger' => [
 *         'channels' => [
 *             'app' => [
 *                 'path'            => 'logs/application.txt',
 *                 'level'           => 'notice', // lines at this level or more severe are always written
 *                 'fingers_crossed' => true,     // optional: hold less severe lines for the request...
 *                 'buffer'          => 200,      // ...(at most this many) and write them only if an error is logged
 *             ],
 *         ],
 *     ],
 *
 * A channel with no config (or no path) gets a logger that discards everything, so code can log to a channel that only
 * some environments define (e.g. a debug channel defined only in the dev config) without checking the environment.
 *
 * The old single-file setting, 'log_location', still configures the 'app' channel when 'channels' doesn't.
 */
class ChannelLoggerBuilder
{
    const DEFAULT_CHANNEL = 'app';
    const DEFAULT_BUFFER  = 200;

    /**
     * PSR-3 level names to Zend priorities (lower number = more severe).
     */
    const LEVELS = [
        'emergency' => ZendLogger::EMERG,
        'alert'     => ZendLogger::ALERT,
        'critical'  => ZendLogger::CRIT,
        'error'     => ZendLogger::ERR,
        'warning'   => ZendLogger::WARN,
        'notice'    => ZendLogger::NOTICE,
        'info'      => ZendLogger::INFO,
        'debug'     => ZendLogger::DEBUG,
    ];

    /** @var array */
    protected $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    /**
     * @param  string $channel
     * @return Logger
     */
    public function build($channel)
    {
        $options = $this->channelConfig($channel);
        $zend    = new ZendLogger();

        if (empty($options['path'])) {
            $zend->addWriter(new Noop());
            return new Logger($zend);
        }

        $path      = $options['path'];
        $level     = static::priority(isset($options['level']) ? $options['level'] : 'debug');
        $formatter = new Simple('%timestamp% [' . $channel . '] %priorityName%: %message% %extra%');

        // Lines at the channel's level or more severe: always written. If the file can't be opened (missing folder,
        // not writable), the channel discards its lines rather than failing the request that wanted to log; the
        // reason goes to PHP's error log instead.
        try {
            $direct = new Stream($path);
        } catch (\Exception $e) {
            error_log(sprintf('tcc_logger: channel "%s" logs nothing: %s', $channel, $e->getMessage()));
            $zend->addWriter(new Noop());
            return new Logger($zend);
        }
        $direct->addFilter(new Priority($level));
        $direct->setFormatter($formatter);

        // Less severe lines: held in memory, and written only once this request logs an error. Added at a higher
        // priority than $direct so the held lines are written before the error that releases them.
        if (!empty($options['fingers_crossed']) && $level < ZendLogger::DEBUG) {
            $held = new Stream($path);
            $held->addFilter(new Priority($level, '>'));
            $held->setFormatter($formatter);

            $buffer = isset($options['buffer']) ? (int) $options['buffer'] : static::DEFAULT_BUFFER;
            $zend->addWriter(new HeldLinesWriter($held, $level, ZendLogger::ERR, $buffer), 2);
        }

        $zend->addWriter($direct, 1);

        // {placeholder} substitution from the context (PSR-3), the request URL, and one id per request so its lines
        // can be grouped.
        $zend->addProcessor(new PsrPlaceholder());
        $zend->addProcessor(new RequestUrl());
        $zend->addProcessor(new RequestId());

        return new Logger($zend);
    }

    /**
     * @param  string $channel
     * @return array
     */
    protected function channelConfig($channel)
    {
        if (isset($this->config['channels'][$channel])) {
            return $this->config['channels'][$channel];
        }

        if ($channel === static::DEFAULT_CHANNEL && empty($this->config['channels'])
            && !empty($this->config['log_location'])
        ) {
            return ['path' => $this->config['log_location']];
        }

        return [];
    }

    /**
     * @param  string|int $level A PSR-3 level name or a Zend priority.
     * @return int
     */
    public static function priority($level)
    {
        if (is_int($level)) {
            return $level;
        }

        $name = strtolower((string) $level);
        if (!isset(static::LEVELS[$name])) {
            throw new \InvalidArgumentException('Unknown log level "' . $level . '".');
        }

        return static::LEVELS[$name];
    }
}
