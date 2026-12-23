<?php

namespace Wexample\SymfonySeo\Tests\Fixtures\App;

/**
 * The fixture app, its icons drawn from a picture of its own.
 */
class FaviconAppKernel extends AppKernel
{
    protected function getConfigFiles(): array
    {
        return [
            ...parent::getConfigFiles(),
            __DIR__.'/config/favicon.yaml',
        ];
    }

    public function getCacheDir(): string
    {
        return parent::getCacheDir().'_favicon';
    }
}
