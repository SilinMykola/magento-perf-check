<?php

declare(strict_types=1);

namespace MonologRecordFixture;

use Monolog\Formatter\FormatterInterface;
use Monolog\Handler\AbstractProcessingHandler;
use Monolog\Processor\ProcessorInterface;

class Handler extends AbstractProcessingHandler
{
    public function isHandling(array $record): bool
    {
        return true;
    }

    protected function write(array $record): void
    {
    }

    /** Not a method of the parent. */
    public function store(array $record): void
    {
    }
}

class Formatter implements FormatterInterface
{
    public function format(array $record): string
    {
        return '';
    }
}

class Processor implements ProcessorInterface
{
    public function __invoke(array $record): array
    {
        return $record;
    }
}

class WorksWithBoth extends AbstractProcessingHandler
{
    protected function write($record): void
    {
    }
}

class Ready extends AbstractProcessingHandler
{
    protected function write(\Monolog\LogRecord $record): void
    {
    }
}

/** Not a handler. */
class Writer
{
    public function write(array $record): void
    {
    }
}

if (\Composer\InstalledVersions::getVersion('monolog/monolog') < '3') {
    class Versioned extends AbstractProcessingHandler
    {
        protected function write(array $record): void
        {
        }
    }
}

trait WritesArrays
{
    protected function write(array $record): void
    {
    }
}

class HandlerWithTrait extends AbstractProcessingHandler
{
    use WritesArrays;
}

trait WritesAnything
{
    protected function write($record): void
    {
    }
}

class HandlerWithOpenTrait extends AbstractProcessingHandler
{
    use WritesAnything;
}

class HandlerThatOverridesTheTrait extends AbstractProcessingHandler
{
    use WritesArrays;

    protected function write($record): void
    {
    }
}
