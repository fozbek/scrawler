<?php

declare(strict_types=1);

namespace Scrawler;

/** @deprecated Scrawler no longer needs a custom error handler. */
final class Bootstrap
{
    public static function init(): void
    {
        // Retained for applications that still call Bootstrap::init().
    }
}
