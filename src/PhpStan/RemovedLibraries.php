<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\PhpStan;

/**
 * Libraries that a Magento release stopped requiring, by the prefix of their classes, and whether a project gets
 * one of them another way: from its own composer.json or from a package that is not Magento's.
 */
final class RemovedLibraries
{
    /** Zend Framework 1 up to 2.4.5; 2.4.6 kept only the parts in ZEND_KEPT, as magento/zend-* packages. */
    public const ZEND = 'magento/zendframework1';

    /** Class prefixes of the magento/zend-* packages that 2.4.6 and later still install. */
    private const ZEND_KEPT = ['Zend_Cache', 'Zend_Db', 'Zend_Exception', 'Zend_Loader', 'Zend_Log', 'Zend_Memory', 'Zend_Pdf'];

    /** Class prefix => package, all gone from the composer.lock of 2.4.8. */
    private const LAMINAS = [
        'Laminas\Crypt\\' => 'laminas/laminas-crypt',
        'Laminas\Db\\' => 'laminas/laminas-db',
        'Laminas\File\\' => 'laminas/laminas-file',
        'Laminas\Mail\\' => 'laminas/laminas-mail',
        'Laminas\Math\\' => 'laminas/laminas-math',
        'Laminas\Mime\\' => 'laminas/laminas-mime',
        'Laminas\OAuth\\' => 'laminas/laminas-oauth',
    ];

    /** @var array<string, true>|null packages that something other than Magento requires */
    private ?array $requiredByOthers = null;

    public function __construct(private readonly string $projectRoot)
    {
    }

    /** The removed package that $class belongs to, or null. */
    public static function packageOf(string $class): ?string
    {
        $class = ltrim($class, '\\');
        if (str_starts_with($class, 'Zend_')) {
            foreach (self::ZEND_KEPT as $kept) {
                if ($class === $kept || str_starts_with($class, $kept . '_')) {
                    return null;
                }
            }

            return self::ZEND;
        }
        foreach (self::LAMINAS as $prefix => $package) {
            if (str_starts_with($class, $prefix)) {
                return $package;
            }
        }

        return null;
    }

    /**
     * Whether the project keeps $package after the upgrade: its composer.json requires it, or an installed package does
     * that is neither Magento's nor one of the removed libraries themselves.
     */
    public function keptByProject(string $package): bool
    {
        $this->requiredByOthers ??= $this->readRequirements();

        return isset($this->requiredByOthers[$package]);
    }

    /**
     * @return array<string, true>
     */
    private function readRequirements(): array
    {
        $required = [];
        $root = self::json($this->projectRoot . '/composer.json');
        // A checkout of magento/magento2 is the core itself: what it requires is what a release drops.
        if (!str_starts_with(self::name($root), 'magento/')) {
            $required = self::requires($root);
        }
        $installed = self::json($this->projectRoot . '/vendor/composer/installed.json');
        $packages = $installed['packages'] ?? $installed;
        foreach (is_array($packages) ? $packages : [] as $package) {
            if (!is_array($package) || preg_match('#^(?:magento|mage-os|laminas)/#', self::name($package)) === 1) {
                continue;
            }
            $required += self::requires($package);
        }

        return $required;
    }

    /**
     * @param array<mixed> $package
     * @return array<string, true>
     */
    private static function requires(array $package): array
    {
        $names = [];
        foreach (is_array($package['require'] ?? null) ? $package['require'] : [] as $name => $_) {
            $names[strtolower((string) $name)] = true;
        }

        return $names;
    }

    /**
     * @param array<mixed> $package
     */
    private static function name(array $package): string
    {
        return is_string($package['name'] ?? null) ? strtolower($package['name']) : '';
    }

    /**
     * @return array<mixed>
     */
    private static function json(string $path): array
    {
        $data = is_file($path) ? json_decode((string) @file_get_contents($path), true) : null;

        return is_array($data) ? $data : [];
    }
}
