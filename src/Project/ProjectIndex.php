<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Project;

/**
 * Magento configuration facts collected from every module of a project, for rules
 * that need to know what is configured outside the file they analyze.
 * Class names are stored normalized: no leading backslash, lower case.
 */
final class ProjectIndex
{
    /**
     * @param array<string, array<string, true>> $proxyArguments class => constructor argument names configured with a \Proxy
     * @param array<string, true> $pluginClasses
     * @param array<string, list<array{class: string, area: string, module: string}>> $observers event => observers
     * @param array<string, true> $mviewViews
     * @param array<string, true> $tablesWithPrimaryKey lower case
     * @param array<string, string> $listFieldResolvers resolver class => a field on a list type it resolves
     * @param array<string, list<string>> $pluginTargets plugin class => classes it is configured on, outside the admin area
     * @param array<string, true> $consoleCommands classes in the commands argument of CommandList
     * @param array<string, true> $cronJobs classes that crontab.xml runs
     * @param array<string, list<string>> $webapiMethods service class => methods that webapi.xml routes call
     * @param array<string, list<string>> $webapiPreferences type => classes di.xml prefers for it in the global and web API areas
     * @param array<string, list<string>> $layoutPlacements block or view model class, as written => frontend layout handles that name it
     * @param array<string, true> $uncacheableHandles handles of $layoutPlacements that no cacheable page uses
     * @param array<string, list<list<string>>> $uniqueKeys table => columns of each primary and unique constraint, lower case, for every table db_schema.xml declares
     * @param array<string, string> $checkoutTemplates real path of each template on the checkout page => "page" when checkout_index_index places it, "site" when default does
     * @param bool $checkoutCspReportOnly a module's config.xml switches the checkout page's CSP to report-only
     * @param array<string, true> $cspScriptHashes Base64 sha256 hashes that csp_whitelist.xml files allow for scripts
     */
    public function __construct(
        public readonly int $moduleCount,
        private readonly array $proxyArguments,
        private readonly array $pluginClasses,
        private readonly array $observers,
        private readonly array $mviewViews,
        private readonly array $tablesWithPrimaryKey,
        private readonly array $listFieldResolvers = [],
        private readonly array $pluginTargets = [],
        private readonly array $consoleCommands = [],
        private readonly array $cronJobs = [],
        private readonly array $webapiMethods = [],
        private readonly array $webapiPreferences = [],
        private readonly array $layoutPlacements = [],
        private readonly array $uncacheableHandles = [],
        private readonly array $uniqueKeys = [],
        private readonly array $checkoutTemplates = [],
        private readonly bool $checkoutCspReportOnly = false,
        private readonly array $cspScriptHashes = [],
    ) {
        foreach (array_keys($layoutPlacements) as $class) {
            $this->placementKeys[self::normalizeClass((string) $class)] = (string) $class;
        }
    }

    /** @var array<string, string> normalized class => class as layouts write it */
    private array $placementKeys = [];

    /**
     * Whether frontend layouts name the class, as a block or as an object argument such as a view model, and
     * every handle that does is on pages that are never cached: account pages, pages with a cacheable="false"
     * block, and handles only those include. A class no layout names gives false.
     */
    public function isOnlyOnUncacheablePages(string $class): bool
    {
        $handles = $this->layoutPlacements[$this->placementKeys[self::normalizeClass($class)] ?? ''] ?? [];
        foreach ($handles as $handle) {
            if (!isset($this->uncacheableHandles[$handle])) {
                return false;
            }
        }

        return $handles !== [];
    }

    /**
     * Whether frontend layouts place the template on the storefront checkout page: in checkout_index_index or in a
     * handle that it includes. The file of the module and the files of themes that override it count alike.
     */
    public function isCheckoutTemplate(string $file): bool
    {
        return $this->checkoutPlacement($file) !== null;
    }

    /**
     * "page" when checkout_index_index or a handle it includes places the template, "site" when only default (or a
     * handle it includes) does, in a container the checkout page keeps; null when the template is not on the page.
     */
    public function checkoutPlacement(string $file): ?string
    {
        $real = realpath($file);

        return $this->checkoutTemplates[$real !== false ? $real : $file] ?? null;
    }

    /** Whether a csp_whitelist.xml allows an inline script with this content by its sha256 hash. */
    public function isWhitelistedScript(string $content): bool
    {
        return isset($this->cspScriptHashes[base64_encode(hash('sha256', $content, true))]);
    }

    /** Whether a module's config.xml sets csp/mode/storefront_checkout_index_index/report_only to 1. */
    public function isCheckoutCspReportOnly(): bool
    {
        return $this->checkoutCspReportOnly;
    }

    /**
     * Classes that frontend layouts place on a handle that a cacheable page may use, as layouts write them.
     *
     * @return list<string>
     */
    public function classesOnCacheablePages(): array
    {
        $classes = [];
        foreach ($this->layoutPlacements as $class => $handles) {
            foreach ($handles as $handle) {
                if (!isset($this->uncacheableHandles[$handle])) {
                    $classes[] = (string) $class;
                    break;
                }
            }
        }

        return $classes;
    }

    public static function normalizeClass(string $class): string
    {
        return strtolower(ltrim(trim($class), '\\'));
    }

    /** True when no Magento module was found: index-dependent rules must stay silent. */
    public function isEmpty(): bool
    {
        return $this->moduleCount === 0;
    }

    public function hasProxyArgument(string $class, string $argument): bool
    {
        return isset($this->proxyArguments[self::normalizeClass($class)][$argument]);
    }

    public function isPluginClass(string $class): bool
    {
        return isset($this->pluginClasses[self::normalizeClass($class)]);
    }

    /**
     * @return list<array{class: string, area: string, module: string}>
     */
    public function observersOf(string $event): array
    {
        return $this->observers[$event] ?? [];
    }

    public function hasMviewView(string $viewId): bool
    {
        return isset($this->mviewViews[$viewId]);
    }

    /**
     * Whether any db_schema.xml declares a primary key on the table, in any case, as MySQL on macOS and Windows
     * treats table names.
     */
    public function tableHasPrimaryKey(string $table): bool
    {
        return isset($this->tablesWithPrimaryKey[strtolower($table)]);
    }

    /**
     * Columns of each primary and unique constraint that db_schema.xml declares on the table, lower case.
     *
     * @return list<list<string>>
     */
    public function uniqueKeysOf(string $table): array
    {
        return $this->uniqueKeys[$table] ?? [];
    }

    /**
     * Normalized classes that $class is a plugin on, outside the admin area.
     *
     * @return list<string>
     */
    public function pluginTargetsOf(string $class): array
    {
        return $this->pluginTargets[self::normalizeClass($class)] ?? [];
    }

    public function isConsoleCommand(string $class): bool
    {
        return isset($this->consoleCommands[self::normalizeClass($class)]);
    }

    public function isCronJob(string $class): bool
    {
        return isset($this->cronJobs[self::normalizeClass($class)]);
    }

    /**
     * Normalized service class => methods that webapi.xml routes call.
     *
     * @return array<string, list<string>>
     */
    public function webapiMethods(): array
    {
        return $this->webapiMethods;
    }

    /**
     * Normalized type => normalized classes that di.xml prefers for it in the global, webapi_rest or
     * webapi_soap area; several when modules disagree, since the index does not know their order.
     *
     * @return array<string, list<string>>
     */
    public function webapiPreferences(): array
    {
        return $this->webapiPreferences;
    }

    /** "Type.field" when the class resolves a field of a type returned inside a list, else null. */
    public function listFieldResolvedBy(string $class): ?string
    {
        return $this->listFieldResolvers[self::normalizeClass($class)] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'moduleCount' => $this->moduleCount,
            'proxyArguments' => $this->proxyArguments,
            'pluginClasses' => $this->pluginClasses,
            'observers' => $this->observers,
            'mviewViews' => $this->mviewViews,
            'tablesWithPrimaryKey' => $this->tablesWithPrimaryKey,
            'listFieldResolvers' => $this->listFieldResolvers,
            'pluginTargets' => $this->pluginTargets,
            'consoleCommands' => $this->consoleCommands,
            'cronJobs' => $this->cronJobs,
            'webapiMethods' => $this->webapiMethods,
            'webapiPreferences' => $this->webapiPreferences,
            'layoutPlacements' => $this->layoutPlacements,
            'uncacheableHandles' => $this->uncacheableHandles,
            'uniqueKeys' => $this->uniqueKeys,
            'checkoutTemplates' => $this->checkoutTemplates,
            'checkoutCspReportOnly' => $this->checkoutCspReportOnly,
            'cspScriptHashes' => $this->cspScriptHashes,
        ];
    }

    /**
     * @param array<string, mixed> $data output of toArray()
     */
    public static function fromArray(array $data): self
    {
        /** @var array{moduleCount: int, proxyArguments: array<string, array<string, true>>, pluginClasses: array<string, true>, observers: array<string, list<array{class: string, area: string, module: string}>>, mviewViews: array<string, true>, tablesWithPrimaryKey: array<string, true>, listFieldResolvers: array<string, string>, pluginTargets: array<string, list<string>>, consoleCommands: array<string, true>, cronJobs: array<string, true>, webapiMethods: array<string, list<string>>, webapiPreferences: array<string, list<string>>, layoutPlacements: array<string, list<string>>, uncacheableHandles: array<string, true>, uniqueKeys: array<string, list<list<string>>>, checkoutTemplates: array<string, string>, checkoutCspReportOnly: bool, cspScriptHashes: array<string, true>} $data */
        return new self(
            $data['moduleCount'],
            $data['proxyArguments'],
            $data['pluginClasses'],
            $data['observers'],
            $data['mviewViews'],
            $data['tablesWithPrimaryKey'],
            $data['listFieldResolvers'],
            $data['pluginTargets'],
            $data['consoleCommands'],
            $data['cronJobs'],
            $data['webapiMethods'],
            $data['webapiPreferences'],
            $data['layoutPlacements'],
            $data['uncacheableHandles'],
            $data['uniqueKeys'],
            $data['checkoutTemplates'],
            $data['checkoutCspReportOnly'],
            $data['cspScriptHashes'],
        );
    }
}
