<?php

namespace App\Support;

use php_user_filter;

/**
 * A stream that refuses to grow past a limit.
 *
 * Attached to a download's buffer, it makes the write fail once the limit is
 * crossed, which aborts the transfer there and then. It counts what is
 * written, so a small compressed body that unpacks to gigabytes is caught too.
 */
class SizeCapFilter extends php_user_filter
{
    private const NAME = 'oikolog.size-cap';

    private int $written = 0;

    /**
     * An empty read/write buffer holding at most `$limit->max` bytes.
     * `$limit->exceeded` turns true when something tried to write more: the
     * stream itself may be closed by then, so it cannot be asked.
     *
     * @param  object{max: int, exceeded: bool}  $limit
     * @return resource
     */
    public static function buffer(object $limit)
    {
        if (! in_array(self::NAME, stream_get_filters(), true)) {
            stream_filter_register(self::NAME, self::class);
        }

        $stream = fopen('php://temp', 'r+b');
        stream_filter_append($stream, self::NAME, STREAM_FILTER_WRITE, $limit);

        return $stream;
    }

    public function filter($in, $out, &$consumed, bool $closing): int
    {
        while ($bucket = stream_bucket_make_writeable($in)) {
            $this->written += $bucket->datalen;
            if ($this->written > $this->params->max) {
                $this->params->exceeded = true;

                return PSFS_ERR_FATAL;
            }

            $consumed += $bucket->datalen;
            stream_bucket_append($out, $bucket);
        }

        return PSFS_PASS_ON;
    }
}
