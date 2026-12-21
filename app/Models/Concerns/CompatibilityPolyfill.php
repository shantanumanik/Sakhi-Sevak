<?php

namespace App\Models\Concerns;

trait CompatibilityPolyfill
{
    /**
     * Compatibility polyfill for environments where Eloquent HasAttributes trait lacks mergeDefaultAttributes.
     */
    protected function mergeDefaultAttributes()
    {
        // Safe polyfill
    }
}
