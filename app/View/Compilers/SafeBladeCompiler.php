<?php

namespace App\View\Compilers;

use ErrorException;
use Illuminate\View\Compilers\BladeCompiler;

/**
 * Windows can report a compiled Blade file as present and then fail filemtime()
 * while another request is rewriting it. Treat that as a stale cache and rebuild
 * the view instead of turning the page into a 500.
 */
class SafeBladeCompiler extends BladeCompiler
{
    public function isExpired($path)
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                return parent::isExpired($path);
            } catch (ErrorException $exception) {
                if (! $this->isStatFailure($exception) || $attempt === 2) {
                    if ($this->isStatFailure($exception)) {
                        return true;
                    }

                    throw $exception;
                }

                clearstatcache(true, $path);
                clearstatcache(true, $this->getCompiledPath($path));
                usleep(50000);
            }
        }

        return true;
    }

    public function compile($path = null)
    {
        try {
            parent::compile($path);
        } catch (ErrorException $exception) {
            if (! $this->isStatFailure($exception)) {
                throw $exception;
            }

            $this->writeCompiled($path);
        }

        $this->bumpCompiledTimestamp();
    }

    protected function writeCompiled($path = null): void
    {
        if ($path) {
            $this->setPath($path);
        }

        $source = $this->getPath();
        if ($this->cachePath === null || $source === null || $source === '') {
            return;
        }

        $contents = $this->compileString($this->files->get($source));
        $contents = $this->appendFilePath($contents);

        $compiledPath = $this->getCompiledPath($source);
        $this->ensureCompiledDirectoryExists($compiledPath);
        $this->files->replace($compiledPath, $contents);
    }

    /**
     * An unchanged compile does not rewrite the cache file, so the source stays
     * newer and every later request compiles again. Move the cache mtime forward.
     */
    protected function bumpCompiledTimestamp(): void
    {
        $source = $this->getPath();
        if ($this->cachePath === null || $source === null || $source === '') {
            return;
        }

        $compiledPath = $this->getCompiledPath($source);
        clearstatcache(true, $source);
        clearstatcache(true, $compiledPath);

        if (! $this->files->exists($compiledPath) || ! $this->files->exists($source)) {
            return;
        }

        try {
            $sourceTime = $this->files->lastModified($source);
            $compiledTime = $this->files->lastModified($compiledPath);
        } catch (ErrorException) {
            return;
        }

        if ($sourceTime >= $compiledTime) {
            touch($compiledPath, $sourceTime + 1);
            clearstatcache(true, $compiledPath);
        }
    }

    protected function isStatFailure(ErrorException $exception): bool
    {
        $message = $exception->getMessage();

        return str_contains($message, 'stat failed')
            || str_contains($message, 'Failed to open stream');
    }
}
