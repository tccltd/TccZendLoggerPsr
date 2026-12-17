TccZendLoggerPsr
================

Provides a PSR-3 compatible wrapper for Zend Logger (using Psr/Log), and named log channels configured per environment.

Services
--------

- `tcc_logger`: the main log (the `app` channel).
- `tcc_logger.<channel>`: any other channel, e.g. `$sm->get('tcc_logger.sms')`.

A channel with no config gets a logger that discards everything, so code can log to a channel that only some 
environments define without checking the environment (e.g., one defined only in the dev config).

If a channel's file can't be opened (missing folder, not writable), that channel discards its lines too, and says why in 
PHP's error log. Logging never fails the request.

Config
------

```php
'tcc_logger' => [
    'channels' => [
        'app' => [
            'path'            => 'logs/application.txt',
            'level'           => 'notice', // this level or more severe is always written
            'fingers_crossed' => true,     // less severe lines are held for the request...
            'buffer'          => 200,      // ...(the last 200) and written only if an error is logged
        ],
    ],
],
```

Levels are the PSR-3 names: emergency, alert, critical, error, warning, notice, info, debug. Every line has the channel 
name and a request id, so the lines of one request can be grouped.

The old `'log_location' => 'path'` setting still works and configures the `app` channel.
