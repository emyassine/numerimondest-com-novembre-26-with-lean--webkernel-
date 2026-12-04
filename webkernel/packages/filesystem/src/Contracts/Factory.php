<?php

namespace Webkernel\Filesystem\Contracts;

use Webkernel\Filesystem\Contracts\Filesystem;

interface Factory
{
    /**
     * Get a filesystem implementation.
     *
     * @param  \UnitEnum|string|null  $name
     * @return Filesystem
     */
    public function disk($name = null);
}
