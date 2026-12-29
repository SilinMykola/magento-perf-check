<?php

declare(strict_types=1);

// Monolog\Logger as Monolog 1 has it, with addError(), addInfo() and err(); addWarning() is left out, as in Monolog 2,
// so that the tests cover both a project before 2.4.4 and one on it.
namespace Monolog {
    class Logger implements \Psr\Log\LoggerInterface
    {
        public function addError($message, array $context = []) { return true; }
        public function addInfo($message, array $context = []) { return true; }
        public function err($message, array $context = []) { return true; }
        public function error($message, array $context = []) { }
        public function warning($message, array $context = []) { }
    }
}

// The parts of Monolog 2 that take a record; Monolog 3 declares LogRecord there instead of array.
namespace Monolog\Handler {
    interface HandlerInterface
    {
        public function isHandling(array $record): bool;
        public function handle(array $record): bool;
    }

    abstract class AbstractProcessingHandler implements HandlerInterface
    {
        public function isHandling(array $record): bool { return true; }
        public function handle(array $record): bool { $this->write($record); return true; }
        abstract protected function write(array $record): void;
    }
}

namespace Monolog\Formatter {
    interface FormatterInterface
    {
        public function format(array $record);
    }
}

namespace Monolog\Processor {
    interface ProcessorInterface
    {
        public function __invoke(array $record): array;
    }
}

namespace Psr\Log {
    interface LoggerInterface
    {
        public function error($message, array $context = []);
        public function warning($message, array $context = []);
    }
}
