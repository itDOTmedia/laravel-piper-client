<?php

namespace Idm\LaravelPiperClient;

use RuntimeException;
use Throwable;

class PiperRequestException extends RuntimeException
{
    public function __construct(public readonly string $procedure, public readonly ?int $status, ?Throwable $previous = null, public readonly ?string $reason = null)
    {
        $what = $status === null ? 'could not reach Piper' : "failed with status {$status}";
        parent::__construct("Piper procedure {$procedure} {$what}.", 0, $previous);
    }

    public function isUnavailable(): bool
    {
        return $this->status === null || $this->status >= 500 || in_array($this->status, [401, 403, 408, 429], true);
    }
}
