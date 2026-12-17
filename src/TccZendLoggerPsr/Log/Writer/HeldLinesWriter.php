<?php

namespace TccZendLoggerPsr\Log\Writer;

use Zend\Log\Writer\FingersCrossed;

/**
 * FingersCrossed that holds only the lines below the channel's level.
 *
 * Zend's FingersCrossed holds every line it is given, so lines that the channel writes straight away (its level or
 * more severe) would take up room in the buffer and push out the less severe lines it is there to keep. This one
 * skips those lines while it is holding, apart from checking whether they release the buffer.
 */
class HeldLinesWriter extends FingersCrossed
{
    /** @var int Zend priority: lines at this priority or more severe are not held. */
    protected $level;

    /**
     * @param \Zend\Log\Writer\WriterInterface $writer   Where held lines are written once released.
     * @param int                              $level    The channel's level (Zend priority).
     * @param int                              $release  Priority that releases the held lines, e.g. Logger::ERR.
     * @param int                              $buffer   Most lines held (the oldest are dropped).
     */
    public function __construct($writer, $level, $release, $buffer)
    {
        // One more than asked for: the line that releases the buffer is added to it too.
        parent::__construct($writer, $release, $buffer > 0 ? $buffer + 1 : 0);
        $this->level = $level;
    }

    protected function doWrite(array $event)
    {
        if ($this->buffering && $event['priority'] <= $this->level && !$this->isActivated($event)) {
            return;
        }

        parent::doWrite($event);
    }
}
