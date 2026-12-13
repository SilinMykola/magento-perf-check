<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Tests\Unit\Xml;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Silin\MagentoPerfCheck\Xml\RenderObserverGuard;

final class RenderObserverGuardTest extends TestCase
{
    private string $file;

    protected function setUp(): void
    {
        $this->file = sys_get_temp_dir() . '/mpr-render-guard-' . getmypid() . '.php';
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
    }

    /**
     * @return iterable<string, array{string, bool}>
     */
    public static function bodies(): iterable
    {
        yield 'name on the left of the comparison' => [
            "if ('header' === \$observer->getElementName()) { \$this->work(); }",
            true,
        ];
        yield 'block name compared after reading the block' => [
            "\$block = \$observer->getEvent()->getBlock(); if (\$block->getNameInLayout() !== 'header') { return; } \$this->work();",
            true,
        ];
        yield 'name read through the event variable' => [
            "\$event = \$observer->getEvent(); \$name = \$event->getElementName(); if (\$name != 'header') { return; } \$this->work();",
            true,
        ];
        yield 'return $this after the wrapping check' => [
            "if (\$observer->getElementName() == 'header') { \$this->work(); } return \$this;",
            true,
        ];
        yield 'in_array of a literal list' => [
            "if (in_array(\$observer->getElementName(), ['header', 'footer'], true)) { \$this->work(); }",
            true,
        ];
        yield 'work returned after the wrapping check' => [
            "if (\$observer->getElementName() == 'header') { \$this->work(); } return \$this->heavy->run();",
            false,
        ];
        yield 'work inside the early return' => [
            "\$block = \$observer->getEvent()->getBlock(); if (!\$block instanceof \\Acme\\Nav) { \$this->repo->save(\$block); return; } \$this->work();",
            false,
        ];
        yield 'work returned by the early return' => [
            "if (\$observer->getElementName() !== 'header') { return \$this->repo->getList(); } \$this->work();",
            false,
        ];
        yield 'instanceof on a property' => [
            "if (\$this->config instanceof \\Acme\\Config) { \$this->work(); }",
            false,
        ];
        yield 'instanceof a class every block extends' => [
            "\$block = \$observer->getBlock(); if (!\$block instanceof \\Magento\\Framework\\View\\Element\\AbstractBlock) { return; } \$this->work();",
            false,
        ];
        yield 'block content read before the check' => [
            "\$html = \$observer->getEvent()->getBlock()->getChildHtml('x'); if (\$observer->getElementName() == 'header') { \$this->work(\$html); }",
            false,
        ];
        yield 'getter on data read from the event' => [
            "\$block = \$observer->getBlock(); \$items = \$block->getLoadedProductCollection(); if (\$observer->getElementName() == 'header') { \$this->work(\$items); }",
            false,
        ];
        yield 'in_array of a configured list' => [
            "if (!in_array(\$observer->getElementName(), \$this->config->getAllowedBlocks())) { return; } \$this->work();",
            false,
        ];
        yield 'in_array of a list with a configured value' => [
            "if (in_array(\$observer->getElementName(), [\$this->config->getMain(), 'footer'])) { \$this->work(); }",
            false,
        ];
        yield 'getter with a computed argument' => [
            "\$block = \$observer->getBlock(\$this->loadId()); if (\$observer->getElementName() == 'header') { \$this->work(\$block); }",
            false,
        ];
        yield 'empty early return check' => [
            "if (\$observer->getElementName() !== 'header') { } \$this->work();",
            false,
        ];
        yield 'name of the block read before the check' => [
            "\$block = \$observer->getBlock(); \$name = \$block->getNameInLayout(); if (\$name !== 'header') { return; } \$this->work();",
            true,
        ];
        yield 'block read through getData and a comment after the check' => [
            "\$block = \$observer->getEvent()->getData('block'); if (\$block instanceof \\Acme\\Nav) { \$this->work(); }\n        // done",
            true,
        ];
        yield 'first-class callable before the check' => [
            "\$note = \$this->getNote(...); if (\$observer->getElementName() == 'x') { \$this->work(\$note); }",
            false,
        ];
        yield 'first-class callable as the name' => [
            "if (\$observer->getElementName(...) == 'x') { \$this->work(); }",
            false,
        ];
        yield 'instanceof the transport' => [
            "\$t = \$observer->getEvent()->getTransport(); if (!\$t instanceof \\Acme\\Transport) { return; } \$this->work(\$t);",
            false,
        ];
        yield 'instanceof the observer' => [
            "if (!\$observer instanceof \\Magento\\Framework\\Event\\Observer) { return; } \$this->work();",
            false,
        ];
        yield 'instanceof DataObject' => [
            "\$b = \$observer->getBlock(); if (!\$b instanceof \\Magento\\Framework\\DataObject) { return; } \$this->work();",
            false,
        ];
        yield 'elseif after the check' => [
            "if (\$observer->getElementName() == 'header') { \$this->work(); } elseif (\$this->x) { \$this->work(); }",
            false,
        ];
        yield 'name of another object' => [
            "if (\$this->layout->getElementName() == 'header') { \$this->work(); }",
            false,
        ];
    }

    #[DataProvider('bodies')]
    public function testExecuteBody(string $body, bool $guarded): void
    {
        file_put_contents($this->file, "<?php\nnamespace Acme\\Rules\\Observer;\nclass Render\n{\n    public function execute(\$observer)\n    {\n        {$body}\n    }\n}\n");

        self::assertSame($guarded, RenderObserverGuard::checksElementFirst($this->file, 'Acme\\Rules\\Observer\\Render'));
    }

    public function testReadsTheExecuteOfTheObserverClass(): void
    {
        $guarded = "public function execute(\$observer) { if (\$observer->getElementName() == 'header') { \$this->work(); } }";
        $unguarded = 'public function execute($observer) { $this->work(); }';
        file_put_contents($this->file, "<?php\nnamespace Acme;\ntrait T { {$guarded} }\nclass Other { {$guarded} }\nclass Render { {$unguarded} }\n");

        self::assertFalse(RenderObserverGuard::checksElementFirst($this->file, 'Acme\\Render'));
        self::assertTrue(RenderObserverGuard::checksElementFirst($this->file, 'Acme\\Other'));
    }

    public function testAliasOfAClassEveryBlockExtends(): void
    {
        file_put_contents($this->file, "<?php\nnamespace Acme;\nuse Magento\\Framework\\View\\Element\\AbstractBlock as BaseBlock;\nclass Render { public function execute(\$o) { \$b = \$o->getBlock(); if (!\$b instanceof BaseBlock) { return; } \$this->work(); } }\n");

        self::assertFalse(RenderObserverGuard::checksElementFirst($this->file, 'Acme\\Render'));
    }

    public function testClassOfTheSameShortNameInAnotherNamespace(): void
    {
        file_put_contents($this->file, "<?php\nnamespace A { class R { public function execute(\$o) { if (\$o->getElementName() == 'x') { \$this->w(); } } } }\nnamespace B { class R { public function execute(\$o) { \$this->w(); } } }\n");

        self::assertFalse(RenderObserverGuard::checksElementFirst($this->file, 'B\\R'));
        self::assertTrue(RenderObserverGuard::checksElementFirst($this->file, '\\A\\R'));
    }

    public function testFileThatIsNotParsedOrMissing(): void
    {
        file_put_contents($this->file, "<?php\nclass Render { public function execute(\$o) { if (\$o->getElementName() == 'x') { } \n");

        self::assertFalse(RenderObserverGuard::checksElementFirst($this->file, 'Render'));
        self::assertFalse(RenderObserverGuard::checksElementFirst($this->file . '.missing', 'Render'));
    }
}
