<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Tests\PhpStan\Rule;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Silin\MagentoPerfCheck\PhpStan\RemovedLibraries;
use Silin\MagentoPerfCheck\PhpStan\Rule\RemovedLibraryClassRule;

/**
 * @extends RuleTestCase<RemovedLibraryClassRule>
 */
final class RemovedLibraryClassRuleTest extends RuleTestCase
{
    private const FIXTURE = __DIR__ . '/../Fixtures/removed-library-class.php';

    private string $project = '';

    protected function getRule(): Rule
    {
        return new RemovedLibraryClassRule(new RemovedLibraries($this->project));
    }

    public static function getAdditionalConfigFiles(): array
    {
        return [__DIR__ . '/../../../extension.neon', __DIR__ . '/../../../extension-experimental.neon'];
    }

    protected function tearDown(): void
    {
        if ($this->project !== '') {
            exec('rm -rf ' . escapeshellarg($this->project));
        }
    }

    public function testFixture(): void
    {
        $this->analyse([self::FIXTURE], [
            [self::zend('Zend_Validate'), 16],
            [self::laminas('Laminas\Mime\Part'), 17],
            [self::laminas('Laminas\Mime\Mime'), 18],
            [self::zend('Zend_Http_Client'), 19],
            [self::zend('Zend_Http_Client'), 21],
            [self::zend('Zend_Validate_Abstract'), 30],
            [self::zend('Zend_Validate_Interface'), 68],
            [self::zend('Zend_Filter_Interface'), 72],
            [self::zend('Zend_Date'), 82],
            [self::zend('Zend_Currency'), 103],
            [self::zend('Zend_Locale'), 130],
        ]);
    }

    public function testPackageThatTheProjectRequiresStays(): void
    {
        $this->project('{"name": "acme/shop", "require": {"laminas/laminas-mime": "^2.12"}}', '{"packages": []}');

        $this->analyse([self::FIXTURE], self::onlyZend());
    }

    public function testProjectWithTheDefaultNameKeepsWhatItRequires(): void
    {
        $this->project('{"name": "magento/project-community-edition", "require": {"laminas/laminas-mime": "^2.12"}}', '{"packages": []}');

        $this->analyse([self::FIXTURE], self::onlyZend());
    }

    public function testPackageThatAnotherPackageRequiresStays(): void
    {
        $this->project('{"name": "acme/shop"}', '{"packages": [{"name": "acme/mailer", "require": {"laminas/laminas-mime": "^2.12"}}]}');

        $this->analyse([self::FIXTURE], self::onlyZend());
    }

    public function testMagentosOwnRequirementDoesNotKeepIt(): void
    {
        $this->project(
            '{"name": "magento/magento2ce", "require": {"laminas/laminas-mime": "^2.9"}}',
            '[{"name": "magento/framework", "require": {"laminas/laminas-mail": "*", "laminas/laminas-mime": "*"}}, {"name": "laminas/laminas-mail", "require": {"laminas/laminas-mime": "*"}}]',
        );

        $this->testFixture();
    }

    public function testRequirementOfAPackageThatMagentoBringsDoesNotKeepIt(): void
    {
        $this->project(
            '{"name": "acme/shop", "require": {"magento/product-community-edition": "2.1.7"}}',
            '[{"name": "magento/product-community-edition", "require": {"acme/session": "*"}}, {"name": "acme/session", "require": {"acme/lib": "*"}},'
                . ' {"name": "acme/lib", "require": {"laminas/laminas-mime": "*"}}]',
        );

        $this->testFixture();
    }

    public function testPackageOfMagentoThatTheProjectRequiresItselfKeepsIt(): void
    {
        $this->project(
            '{"name": "acme/shop", "require": {"magento/product-community-edition": "2.1.7", "acme/session": "*"}}',
            '[{"name": "magento/product-community-edition", "require": {"acme/session": "*"}}, {"name": "acme/session", "require": {"laminas/laminas-mime": "*"}}]',
        );

        $this->analyse([self::FIXTURE], self::onlyZend());
    }

    public function testDependencyOfALibraryThatTheProjectRequiresStays(): void
    {
        $this->project(
            '{"name": "acme/shop", "require": {"magento/product-community-edition": "2.4.7", "laminas/laminas-mail": "*"}}',
            '[{"name": "magento/product-community-edition", "require": {"laminas/laminas-mail": "*", "laminas/laminas-mime": "*"}},'
                . ' {"name": "laminas/laminas-mail", "require": {"laminas/laminas-mime": "*"}}]',
        );

        $this->analyse([self::FIXTURE], self::onlyZend());
    }

    public function testCoreCheckoutKeepsNothing(): void
    {
        $this->project(
            '{"name": "magento/magento2ce", "require": {"laminas/laminas-mail": "*"}}',
            '[{"name": "laminas/laminas-mail", "require": {"laminas/laminas-mime": "*"}}]',
        );

        $this->testFixture();
    }

    public function testModuleThatRequiresTheFrameworkDoesNotKeepItsLibraries(): void
    {
        $this->project(
            '{"name": "acme/shop", "require": {"acme/module": "*"}}',
            '[{"name": "acme/module", "require": {"magento/framework": "*"}}, {"name": "magento/framework", "require": {"laminas/laminas-mime": "*"}}]',
        );

        $this->testFixture();
    }

    private function project(string $composer, string $installed): void
    {
        $this->project = sys_get_temp_dir() . '/mpc-lib-' . bin2hex(random_bytes(4));
        mkdir($this->project . '/vendor/composer', 0777, true);
        file_put_contents($this->project . '/composer.json', $composer);
        file_put_contents($this->project . '/vendor/composer/installed.json', $installed);
    }

    /**
     * @return list<array{string, int}>
     */
    private static function onlyZend(): array
    {
        return [
            [self::zend('Zend_Validate'), 16],
            [self::zend('Zend_Http_Client'), 19],
            [self::zend('Zend_Http_Client'), 21],
            [self::zend('Zend_Validate_Abstract'), 30],
            [self::zend('Zend_Validate_Interface'), 68],
            [self::zend('Zend_Filter_Interface'), 72],
            [self::zend('Zend_Date'), 82],
            [self::zend('Zend_Currency'), 103],
            [self::zend('Zend_Locale'), 130],
        ];
    }

    private static function zend(string $class): string
    {
        return '[U-LIB-01] ' . $class . ' belongs to Zend Framework 1 (magento/zendframework1), which Magento does not install from 2.4.6, '
            . 'so this code fails with "Class not found". Use the laminas/* class that replaced it.';
    }

    private static function laminas(string $class): string
    {
        return '[U-LIB-02] ' . $class . ' belongs to laminas/laminas-mime, which Magento does not install from 2.4.8, '
            . 'so this code fails with "Class not found". Replace it, or require the package in the composer.json of the module.';
    }
}
