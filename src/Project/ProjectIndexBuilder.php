<?php

declare(strict_types=1);

namespace Silin\MagentoPerfCheck\Project;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Silin\MagentoPerfCheck\Xml\LayoutHandles;
use Silin\MagentoPerfCheck\Xml\Rule\NonCacheableBlockRule;

/**
 * Builds the ProjectIndex from app/code and every Composer package that is a Magento
 * module, regardless of which paths are analyzed. Reads etc/ files and the frontend layouts of modules and themes,
 * and writes nothing into the project; the result is cached in the system temp directory.
 */
final class ProjectIndexBuilder
{
    private const XSI = 'http://www.w3.org/2001/XMLSchema-instance';

    /** Indexed files, relative to a module's etc/ directory; * is one area directory. */
    /** Part of the cache key: raise it when the same files start to give a different index. */
    private const INDEX_VERSION = 13;

    private const MODULE_CONFIG = 'app/etc/config.php';

    private const FILES = ['di.xml', '*/di.xml', 'events.xml', '*/events.xml', 'mview.xml', 'db_schema.xml', 'schema.graphqls', 'crontab.xml', 'webapi.xml'];

    /** Areas whose di.xml preferences apply to web API requests. */
    private const WEBAPI_AREAS = ['global', 'webapi_rest', 'webapi_soap'];

    private const COMMAND_LISTS = ['magento\\framework\\console\\commandlist', 'magento\\framework\\console\\commandlistinterface'];

    public function __construct(private readonly ?string $cacheDir = null)
    {
    }

    public function build(string $projectRoot): ProjectIndex
    {
        $modules = $this->moduleRoots($projectRoot);
        $files = $this->indexedFiles($projectRoot, $modules);
        $layouts = LayoutHandles::layoutFiles($projectRoot, $modules);

        $cacheFile = $this->cacheFile($projectRoot, $this->fingerprintOf($modules, $files, [...$layouts, ...self::routeFiles($modules), ...self::configFiles($modules)]));
        if (is_file($cacheFile)) {
            $data = json_decode((string) file_get_contents($cacheFile), true);
            if (is_array($data)) {
                /** @var array<string, mixed> $data */
                return ProjectIndex::fromArray($data);
            }
        }

        $index = $this->index(count($modules), $files, $this->layoutPlacements($projectRoot, $modules, $layouts));
        $this->writeCache($cacheFile, $index);

        return $index;
    }

    /**
     * Module directories: app/code/<Vendor>/<Module> and Composer packages with etc/module.xml.
     *
     * @return array<string, string> module root => module name
     */
    public function moduleRoots(string $projectRoot): array
    {
        $disabled = self::disabledModules($projectRoot);

        return array_filter($this->allModuleRoots($projectRoot), static fn (string $name): bool => !isset($disabled[$name]));
    }

    /**
     * Directories of the modules set to 0 in app/etc/config.php: Magento loads neither their code
     * nor their configuration. A Composer package is listed both as installed (vendor/..., which
     * may be a symlink) and resolved, since files are found under either.
     *
     * @return array<string, string> directory => module name
     */
    public function disabledModuleRoots(string $projectRoot): array
    {
        $disabled = self::disabledModules($projectRoot);
        $roots = [];
        foreach ($this->allModuleRoots($projectRoot, $asInstalled) as $root => $name) {
            if (isset($disabled[$name])) {
                $roots[$root] = $name;
                $roots[$asInstalled[$root]] = $name;
            }
        }
        ksort($roots);

        return $roots;
    }

    /**
     * Module names set to 0 or false in the modules list of app/etc/config.php. The file is read
     * as text, never run; a module missing from the list counts as enabled.
     *
     * @return array<string, true>
     */
    public static function disabledModules(string $projectRoot): array
    {
        $content = @file_get_contents($projectRoot . '/' . self::MODULE_CONFIG);
        if (!is_string($content)) {
            return [];
        }
        // Tokenizing does not run the file; comments go, so a bracket or a module name in one does not count.
        $code = '';
        foreach (token_get_all($content) as $token) {
            $code .= is_array($token) ? (in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true) ? ' ' : $token[1]) : $token;
        }
        if (preg_match('/([\'"])modules\1\s*=>\s*(?:array\s*\(|\[)([^\])]*)/i', $code, $list) !== 1) {
            return [];
        }
        preg_match_all('/([\'"])([A-Za-z0-9]+_[A-Za-z0-9]+)\1\s*=>\s*(?:0|false)\b/i', $list[2], $matches);

        return array_fill_keys($matches[2], true);
    }

    /**
     * @param ?array<string, string> $asInstalled
     * @param-out array<string, string> $asInstalled module root => the same directory as Composer installed it, before symlinks
     * @return array<string, string> module root => module name
     */
    private function allModuleRoots(string $projectRoot, ?array &$asInstalled = null): array
    {
        $roots = [];
        $asInstalled = [];
        foreach (glob($projectRoot . '/app/code/*/*/etc/module.xml') ?: [] as $moduleXml) {
            $roots[dirname($moduleXml, 2)] = $moduleXml;
            $asInstalled[dirname($moduleXml, 2)] = dirname($moduleXml, 2);
        }

        $installed = $projectRoot . '/vendor/composer/installed.json';
        $data = is_file($installed) ? json_decode((string) file_get_contents($installed), true) : null;
        // Composer 2 wraps the list in "packages"; Composer 1 stored the list itself
        // and wrote no install-path, as each package lies in vendor/<name>.
        $packages = is_array($data) ? ($data['packages'] ?? $data) : [];
        foreach (is_array($packages) ? $packages : [] as $package) {
            if (!is_array($package)) {
                continue;
            }
            $installPath = $package['install-path'] ?? (is_string($package['name'] ?? null) ? '../' . $package['name'] : null);
            if (!is_string($installPath)) {
                continue;
            }
            $path = self::normalize($projectRoot . '/vendor/composer/' . $installPath);
            $root = realpath($path);
            if ($root === false) {
                continue;
            }
            foreach (['', '/src'] as $suffix) {
                if (is_file($root . $suffix . '/etc/module.xml')) {
                    $roots[$root . $suffix] = $root . $suffix . '/etc/module.xml';
                    $asInstalled[$root . $suffix] = $path . $suffix;
                }
            }
        }

        $modules = [];
        foreach ($roots as $root => $moduleXml) {
            $content = (string) @file_get_contents($moduleXml);
            $modules[$root] = preg_match('#<module\s[^>]*\bname\s*=\s*"([^"]+)"#', $content, $m) === 1 ? $m[1] : '';
        }
        ksort($modules);

        return $modules;
    }

    /**
     * Resolves "." and ".." in an absolute path without following symlinks.
     */
    private static function normalize(string $path): string
    {
        $parts = [];
        foreach (explode('/', $path) as $part) {
            if ($part === '..') {
                array_pop($parts);
            } elseif ($part !== '.' && $part !== '') {
                $parts[] = $part;
            }
        }

        return '/' . implode('/', $parts);
    }

    /**
     * @param array<string, string> $modules
     * @return list<array{path: string, module: string, area: string, name: string}>
     */
    private function indexedFiles(string $projectRoot, array $modules): array
    {
        $files = [];
        foreach ($modules as $root => $module) {
            foreach (self::FILES as $pattern) {
                foreach (glob($root . '/etc/' . $pattern) ?: [] as $path) {
                    $relative = substr($path, strlen($root) + 5);
                    $area = str_contains($relative, '/') ? dirname($relative) : 'global';
                    $files[] = ['path' => $path, 'module' => $module, 'area' => $area, 'name' => basename($path)];
                }
            }
        }
        if (is_file($projectRoot . '/app/etc/di.xml')) {
            $files[] = ['path' => $projectRoot . '/app/etc/di.xml', 'module' => '', 'area' => 'global', 'name' => 'di.xml'];
        }

        return $files;
    }

    /**
     * Changes whenever an XML file behind the index changes. PHP rules read the index, so
     * PHPStan results cached for another fingerprint are out of date.
     */
    public function fingerprint(string $projectRoot): string
    {
        $modules = $this->moduleRoots($projectRoot);

        // P-COL-02 reads unique keys from the setup scripts of a module, present or not.
        $setupScripts = [];
        foreach (array_keys($modules) as $root) {
            array_push($setupScripts, $root . '/Setup/InstallSchema.php', $root . '/Setup/UpgradeSchema.php');
        }

        return $this->fingerprintOf($modules, $this->indexedFiles($projectRoot, $modules), [...LayoutHandles::layoutFiles($projectRoot, $modules), ...self::routeFiles($modules), ...self::stylesheetFiles($projectRoot, $modules), ...$setupScripts]);
    }

    /**
     * @param array<string, string> $modules module root => module name
     * @param list<array{path: string, module: string, area: string, name: string}> $files
     * @param list<string> $layouts frontend layout files, the storefront routes that tell which handles are pages, and
     *     the stylesheets T-06 reads
     */
    private function fingerprintOf(array $modules, array $files, array $layouts): string
    {
        // The module list counts too: a module added, enabled or disabled changes the index without changing a file.
        $fingerprint = self::INDEX_VERSION . "\n" . implode("\n", array_keys($modules)) . "\n";
        foreach ([...array_column($files, 'path'), ...$layouts] as $path) {
            $fingerprint .= $path . '|' . (int) @filesize($path) . '|' . (int) @filemtime($path) . "\n";
        }

        return md5($fingerprint);
    }

    /**
     * @param array<string, string> $modules
     * @return list<string>
     */
    private static function routeFiles(array $modules): array
    {
        $files = array_values(array_filter(array_map(static fn (string $root): string => $root . '/etc/frontend/routes.xml', array_keys($modules)), 'is_file'));
        // The storefront controllers decide which handles are pages (LayoutHandles).
        foreach (array_keys($modules) as $root) {
            array_push($files, ...LayoutHandles::controllerFiles($root));
        }

        return $files;
    }

    /**
     * The CSS and LESS files that T-06 reads beside a template: under web/css of each module's view/frontend and
     * view/base, and of the themes in app/design/frontend and their module folders. A PHP result cached before
     * one of them changed is out of date.
     *
     * @param array<string, string> $modules
     * @return list<string>
     */
    private static function stylesheetFiles(string $projectRoot, array $modules): array
    {
        $directories = [];
        foreach (array_keys($modules) as $root) {
            array_push($directories, $root . '/view/frontend/web/css', $root . '/view/base/web/css');
        }
        array_push($directories, ...(glob($projectRoot . '/app/design/frontend/*/*/web/css') ?: []), ...(glob($projectRoot . '/app/design/frontend/*/*/*_*/web/css') ?: []));
        $files = [];
        foreach ($directories as $directory) {
            if (!is_dir($directory)) {
                continue;
            }
            try {
                $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::LEAVES_ONLY, \RecursiveIteratorIterator::CATCH_GET_CHILD);
                foreach ($iterator as $file) {
                    if ($file instanceof \SplFileInfo && preg_match('/\.(css|less)$/', $file->getFilename()) === 1) {
                        $files[] = $file->getPathname();
                    }
                }
            } catch (\UnexpectedValueException) {
                continue;
            }
        }
        sort($files);

        return $files;
    }

    private function cacheFile(string $projectRoot, string $fingerprint): string
    {
        $dir = $this->cacheDir !== null ? $this->cacheDir . '/' . md5($projectRoot) : WorkDirectory::forProject($projectRoot);

        return $dir . '/index-' . $fingerprint . '.json';
    }

    private function writeCache(string $cacheFile, ProjectIndex $index): void
    {
        $dir = dirname($cacheFile);
        if (!is_dir($dir) && !@mkdir($dir, 0777, true) && !is_dir($dir)) {
            return;
        }
        foreach (glob($dir . '/index-*.json') ?: [] as $stale) {
            @unlink($stale);
        }
        $temp = $cacheFile . '.' . getmypid();
        if (@file_put_contents($temp, json_encode($index->toArray(), JSON_THROW_ON_ERROR)) !== false) {
            @rename($temp, $cacheFile);
        }
    }

    /**
     * Where frontend layouts place each block class and object argument (view models), and which of those handles
     * no cacheable page uses: account pages (LayoutHandles), handles whose files hold a block with
     * cacheable="false" that no ifconfig switches and no file of the handle removes, with the elements around it,
     * and handles only such handles include. Handles X-LAY-03 reports do not count that way: their cacheable="false"
     * block is an error to fix. A storefront controller action's handle is a page and decides for itself (LayoutHandles).
     * X-LAY-01's allowlist does not count either: it names pages where being uncacheable is acceptable, not pages
     * that are never cached.
     *
     * @param array<string, string> $modules
     * @param list<string> $layouts
     * @return array{array<string, list<string>>, array<string, true>, array<string, string>, bool, array<string, true>}
     */
    private function layoutPlacements(string $projectRoot, array $modules, array $layouts): array
    {
        $placements = [];
        $names = [];
        $nonCacheable = [];
        $removed = [];
        $templates = [];
        $hiddenNames = [];
        $updates = [];
        foreach ($layouts as $file) {
            $xpath = $this->load($file);
            if ($xpath === null) {
                continue;
            }
            $handle = basename($file, '.xml');
            $templates[$handle] ??= [];
            array_push($templates[$handle], ...$this->templatesIn($xpath, self::moduleOfLayout($file, $modules)));
            foreach ($this->elements($xpath, '//referenceBlock[@remove="true" or @display="false"] | //referenceContainer[@remove="true" or @display="false"]') as $hidden) {
                $hiddenNames[$handle][$hidden->getAttribute('name')] = true;
            }
            foreach ($this->elements($xpath, '/*/update[@handle]') as $update) {
                $updates[$handle][$update->getAttribute('handle')] = true;
            }
            $classes = array_map(static fn (DOMElement $block): string => $block->getAttribute('class'), $this->elements($xpath, '//block[@class] | //referenceBlock[@class]'));
            foreach ($this->elements($xpath, '//argument | //item') as $argument) {
                if ($this->xsiType($argument) === 'object' && trim($argument->textContent) !== '') {
                    $classes[] = $argument->textContent;
                }
            }
            foreach ($classes as $class) {
                $key = ProjectIndex::normalizeClass($class);
                $placements[$key][$handle] = true;
                $names[$key] ??= ltrim(trim($class), '\\');
            }
            // Magento reads remove as a boolean (Layout\Reader\Block), so "1" removes too.
            $removing = "[translate(@remove, 'TRUE', 'true') = 'true' or @remove = '1']";
            foreach ($this->elements($xpath, '//referenceBlock' . $removing . ' | //referenceContainer' . $removing . ' | //remove[@name]') as $remove) {
                $removed[$handle][$remove->getAttribute('name')] = true;
            }
            // On a handle X-LAY-03 reports, the block is an error to fix, not a sign of a personal page.
            if (NonCacheableBlockRule::isShopWide($handle) && !NonCacheableBlockRule::isDefaultAllowlisted($handle)) {
                continue;
            }
            foreach ($this->elements($xpath, "//block[@cacheable='false']") as $block) {
                // The block, or an element around it, that has an ifconfig or that a file removes may not be on the page.
                $chain = [];
                for ($node = $block; $node instanceof DOMElement; $node = $node->parentNode) {
                    $chain[] = $node;
                }
                $nonCacheable[$handle][] = $chain;
            }
        }
        $private = [];
        foreach ($nonCacheable as $handle => $blocks) {
            foreach ($blocks as $chain) {
                $present = true;
                foreach ($chain as $element) {
                    $present = $present && !$element->hasAttribute('ifconfig')
                        && !isset($removed[$handle][$element->getAttribute('name')]);
                }
                if ($present) {
                    $private[$handle] = true;
                }
            }
        }
        $handles = LayoutHandles::fromProject($projectRoot, $modules);
        $personal = static fn (string $handle): bool => isset($private[$handle])
            || isset($private[str_starts_with($handle, 'hyva_') ? substr($handle, 5) : $handle]);
        $uncacheable = [];
        foreach (array_unique(array_merge(...array_map('array_keys', array_values($placements)))) as $handle) {
            // A cacheable="false" block makes every page with the handle uncacheable, page or included handle alike.
            if ($handles->isPersonal((string) $handle, static fn (string $page): bool => false, true, $personal)) {
                $uncacheable[(string) $handle] = true;
            }
        }

        $byName = [];
        foreach ($placements as $key => $in) {
            $byName[$names[$key]] = array_map('strval', array_keys($in));
        }

        return [$byName, $uncacheable, self::checkoutTemplateFiles($projectRoot, $modules, $templates, $updates, $hiddenNames), $this->checkoutCspReportOnly($modules), $this->cspScriptHashes($modules)];
    }

    /** The page whose Content Security Policy Magento enforces from 2.4.7 (Magento_Checkout's config.xml). */
    private const CHECKOUT_HANDLE = 'checkout_index_index';

    /**
     * What Magento_Checkout's checkout_index_index.xml removes at 2.4.9. A project on a release whose layout does not
     * remove them yet gets this layout with the upgrade.
     */
    private const CHECKOUT_REMOVES = ['page.messages' => true, 'authentication-popup' => true];

    /**
     * Containers of Magento's "empty" and "checkout" page layouts and of Magento_Theme's default.xml that the
     * checkout page keeps. The header and footer containers belong to the 1column layout and are not on it.
     */
    private const CHECKOUT_CONTAINERS = [
        'root', 'after.body.start', 'page.wrapper', 'global.notices', 'main.content', 'columns.top', 'columns', 'main',
        'page.bottom.container', 'before.body.end', 'head.additional', 'content', 'content.top', 'content.aside',
        'content.bottom', 'checkout.header.container', 'checkout.header.wrapper',
    ];

    /**
     * The templates a layout file gives to blocks, as "Module_Name::path": the template attribute of a block or of
     * a reference to one, and a template argument. A name without a module is that of the block's class, or of the
     * module that the layout file belongs to. With each, the names of the block and of the elements around it,
     * outermost first.
     *
     * @return list<array{template: string, names: list<string>}>
     */
    private function templatesIn(DOMXPath $xpath, string $layoutModule): array
    {
        $templates = [];
        $nodes = $this->elements($xpath, '//block[@template] | //referenceBlock[@template] | //argument[@name="template"] | //action[@method="setTemplate"]/argument');
        foreach ($nodes as $node) {
            $template = trim($node->hasAttribute('template') ? $node->getAttribute('template') : $node->textContent);
            if (!str_ends_with($template, '.phtml')) {
                continue;
            }
            for ($block = $node; $block instanceof DOMElement && !in_array($block->tagName, ['block', 'referenceBlock'], true); $block = $block->parentNode) {
                continue;
            }
            if (!str_contains($template, '::')) {
                $class = $block instanceof DOMElement ? explode('\\', ltrim(trim($block->getAttribute('class')), '\\')) : [];
                $module = count($class) > 2 && $class[1] !== 'Framework' ? $class[0] . '_' . $class[1] : $layoutModule;
                $template = $module . '::' . $template;
            }
            $names = [];
            for ($element = $block; $element instanceof DOMElement; $element = $element->parentNode) {
                if (in_array($element->tagName, ['block', 'referenceBlock', 'container', 'referenceContainer'], true)) {
                    array_unshift($names, $element->getAttribute('name'));
                }
            }
            $templates[] = ['template' => $template, 'names' => $names];
        }

        return $templates;
    }

    /**
     * The module a layout file belongs to: the directory "Vendor_Module" of a theme, or the module it lies in.
     *
     * @param array<string, string> $modules
     */
    private static function moduleOfLayout(string $file, array $modules): string
    {
        $file = str_replace('\\', '/', $file);
        foreach ($modules as $root => $module) {
            if (str_starts_with($file, str_replace('\\', '/', $root) . '/view/')) {
                return $module;
            }
        }

        return preg_match('#/([A-Za-z0-9]+_[A-Za-z0-9]+)/layout/#', $file, $match) === 1 ? $match[1] : '';
    }

    /**
     * The files of the templates on the checkout page: in the module, and in every frontend theme that overrides the
     * template. A template is on the page when checkout_index_index or a handle it includes places it ("page"), or
     * when default (or a handle it includes) places it in a container that the checkout page keeps ("site"). One
     * that the checkout handles remove or hide, by its block or by an element around it, is not.
     *
     * @param array<string, string> $modules
     * @param array<string, list<array{template: string, names: list<string>}>> $templates by handle
     * @param array<string, array<string, true>> $updates handle => handles it includes
     * @param array<string, array<string, true>> $hiddenNames handle => names it removes or hides
     * @return array<string, string> real path => "page" or "site"
     */
    private static function checkoutTemplateFiles(string $projectRoot, array $modules, array $templates, array $updates, array $hiddenNames): array
    {
        $closure = static function (string $start) use ($updates): array {
            $handles = [];
            $queue = [$start];
            while (($handle = array_pop($queue)) !== null) {
                if (!isset($handles[$handle])) {
                    $handles[$handle] = true;
                    array_push($queue, ...array_map('strval', array_keys($updates[$handle] ?? [])));
                }
            }

            return array_map('strval', array_keys($handles));
        };
        $checkout = $closure(self::CHECKOUT_HANDLE);
        $hidden = self::CHECKOUT_REMOVES;
        foreach ($checkout as $handle) {
            $hidden += $hiddenNames[$handle] ?? [];
        }
        $placed = [];
        foreach ([[$closure('default'), true], [$checkout, false]] as [$handles, $keptContainersOnly]) {
            foreach ($handles as $handle) {
                foreach ($templates[$handle] ?? [] as ['template' => $template, 'names' => $names]) {
                    if (array_intersect_key(array_flip($names), $hidden) !== []
                        || ($keptContainersOnly && !in_array($names[0] ?? 'root', self::CHECKOUT_CONTAINERS, true))
                    ) {
                        continue;
                    }
                    $placed[$template] = $keptContainersOnly ? 'site' : 'page';
                }
            }
        }
        $themes = [
            ...(glob($projectRoot . '/app/design/frontend/*/*', GLOB_ONLYDIR) ?: []),
            ...array_map('dirname', LayoutHandles::composerFrontendThemes($projectRoot)),
        ];
        $roots = [];
        foreach ($modules as $root => $module) {
            $roots[$module][] = $root;
        }
        $files = [];
        foreach ($placed as $template => $by) {
            [$module, $path] = explode('::', (string) $template, 2);
            $candidates = array_map(static fn (string $theme): string => $theme . '/' . $module . '/templates/' . $path, $themes);
            foreach ($roots[$module] ?? [] as $root) {
                $candidates[] = $root . '/view/frontend/templates/' . $path;
                $candidates[] = $root . '/view/base/templates/' . $path;
            }
            foreach ($candidates as $candidate) {
                $real = realpath($candidate);
                if ($real !== false) {
                    $files[$real] = $by;
                }
            }
        }

        return $files;
    }

    /**
     * @param array<string, string> $modules
     * @return list<string>
     */
    private static function configFiles(array $modules): array
    {
        $files = [];
        foreach (array_keys($modules) as $root) {
            array_push($files, $root . '/etc/config.xml', $root . '/etc/csp_whitelist.xml', $root . '/etc/frontend/csp_whitelist.xml');
        }

        return array_values(array_filter($files, 'is_file'));
    }

    /**
     * The sha256 hashes that csp_whitelist.xml files allow for script-src, Base64 as written.
     *
     * @param array<string, string> $modules
     * @return array<string, true>
     */
    private function cspScriptHashes(array $modules): array
    {
        $hashes = [];
        foreach (self::configFiles($modules) as $file) {
            $xpath = basename($file) === 'csp_whitelist.xml' ? $this->load($file) : null;
            foreach ($xpath === null ? [] : $this->elements($xpath, '//policy[@id="script-src" or @id="script-src-elem"]/values/value[@type="hash"]') as $value) {
                $hashes[trim($value->textContent)] = true;
            }
        }

        return $hashes;
    }

    /**
     * Whether a module switches the Content Security Policy of the checkout page back to report-only.
     *
     * @param array<string, string> $modules
     */
    private function checkoutCspReportOnly(array $modules): bool
    {
        foreach (self::configFiles($modules) as $file) {
            $xpath = basename($file) === 'config.xml' ? $this->load($file) : null;
            if ($xpath !== null && $this->elements($xpath, '/config/default/csp/mode/storefront_' . self::CHECKOUT_HANDLE . '/report_only[normalize-space() = "1"]') !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<array{path: string, module: string, area: string, name: string}> $files
     * @param array{array<string, list<string>>, array<string, true>, array<string, string>, bool, array<string, true>} $layout
     */
    private function index(int $moduleCount, array $files, array $layout = [[], [], [], false, []]): ProjectIndex
    {
        $proxies = [];
        $plugins = [];
        $observers = [];
        $views = [];
        $tables = [];
        $constraints = [];
        $disabledConstraints = [];
        $disabledTables = [];
        $virtualTypes = [];
        $virtualProxies = [];
        $schemas = [];
        $pluginsByName = [];
        $disabledPlugins = [];
        $commands = [];
        $cronJobs = [];
        $webapiMethods = [];
        $preferences = [];

        foreach ($files as $file) {
            if ($file['name'] === 'schema.graphqls') {
                $schemas[] = $file['path'];
                continue;
            }
            $xpath = $this->load($file['path']);
            if ($xpath === null) {
                continue;
            }
            switch ($file['name']) {
                case 'di.xml':
                    if (in_array($file['area'], self::WEBAPI_AREAS, true)) {
                        foreach ($this->elements($xpath, '/config/preference') as $preference) {
                            if ($preference->getAttribute('for') !== '' && $preference->getAttribute('type') !== '') {
                                $preferences[ProjectIndex::normalizeClass($preference->getAttribute('for'))][ProjectIndex::normalizeClass($preference->getAttribute('type'))] = true;
                            }
                        }
                    }
                    foreach ($this->elements($xpath, '/config/type | /config/virtualType') as $type) {
                        $name = ProjectIndex::normalizeClass($type->getAttribute('name'));
                        if ($type->localName === 'virtualType' && $type->getAttribute('type') !== '') {
                            $virtualTypes[$name] = ProjectIndex::normalizeClass($type->getAttribute('type'));
                        }
                        foreach ($this->elements($xpath, 'arguments/argument', $type) as $argument) {
                            if ($this->xsiType($argument) === 'object' && str_ends_with(trim($argument->textContent), '\\Proxy')) {
                                $proxies[$name][$argument->getAttribute('name')] = true;
                                if ($type->localName === 'virtualType') {
                                    $virtualProxies[$name][] = $argument->getAttribute('name');
                                }
                            }
                        }
                        foreach ($this->elements($xpath, 'plugin', $type) as $plugin) {
                            if ($plugin->getAttribute('type') !== '') {
                                $class = ProjectIndex::normalizeClass($plugin->getAttribute('type'));
                                $plugins[$class] = true;
                                if ($file['area'] !== 'adminhtml') {
                                    $pluginsByName[$name][$plugin->getAttribute('name')] = $class;
                                }
                            }
                            if ($this->isDisabled($plugin)) {
                                $disabledPlugins[$name][$plugin->getAttribute('name')] = true;
                            }
                        }
                        if ($file['area'] === 'global' && in_array($name, self::COMMAND_LISTS, true)) {
                            foreach ($this->elements($xpath, 'arguments/argument[@name="commands"]/item', $type) as $item) {
                                if ($this->xsiType($item) === 'object') {
                                    $commands[ProjectIndex::normalizeClass($item->textContent)] = true;
                                }
                            }
                        }
                    }
                    break;
                case 'webapi.xml':
                    foreach ($this->elements($xpath, '/routes/route/service') as $service) {
                        if ($service->getAttribute('class') !== '' && $service->getAttribute('method') !== '') {
                            $webapiMethods[ProjectIndex::normalizeClass($service->getAttribute('class'))][$service->getAttribute('method')] = true;
                        }
                    }
                    break;
                case 'crontab.xml':
                    foreach ($this->elements($xpath, '/config/group/job') as $job) {
                        if ($job->getAttribute('instance') !== '') {
                            $cronJobs[ProjectIndex::normalizeClass($job->getAttribute('instance'))] = true;
                        }
                    }
                    break;
                case 'events.xml':
                    foreach ($this->elements($xpath, '/config/event/observer') as $observer) {
                        $event = $observer->parentNode instanceof DOMElement ? $observer->parentNode->getAttribute('name') : '';
                        if ($event !== '' && $observer->getAttribute('instance') !== '') {
                            $observers[$event][] = [
                                'class' => ltrim($observer->getAttribute('instance'), '\\'),
                                'area' => $file['area'],
                                'module' => $file['module'],
                            ];
                        }
                    }
                    break;
                case 'mview.xml':
                    foreach ($this->elements($xpath, '/config/view') as $view) {
                        $views[$view->getAttribute('id')] = true;
                    }
                    break;
                case 'db_schema.xml':
                    foreach ($this->elements($xpath, '/schema/table') as $table) {
                        $tableName = strtolower($table->getAttribute('name'));
                        $constraints[$tableName] ??= [];
                        if ($this->isDisabled($table)) {
                            $disabledTables[$tableName] = true;
                        }
                        foreach ($this->elements($xpath, 'constraint', $table) as $constraint) {
                            if ($this->xsiType($constraint) === 'primary') {
                                $tables[$tableName] = true;
                            }
                            if (in_array($this->xsiType($constraint), ['primary', 'unique'], true)) {
                                // Modules merge a constraint by its referenceId: columns add up, and one may disable it.
                                $id = $tableName . '|' . $constraint->getAttribute('referenceId');
                                if ($this->isDisabled($constraint)) {
                                    $disabledConstraints[$id] = true;
                                }
                                foreach ($this->elements($xpath, 'column', $constraint) as $column) {
                                    $constraints[$tableName][$id][strtolower($column->getAttribute('name'))] = true;
                                }
                            }
                        }
                    }
                    break;
            }
        }

        // A Proxy configured on a virtual type covers the class it is based on.
        foreach ($virtualProxies as $virtualType => $arguments) {
            $class = self::baseOfVirtualType($virtualType, $virtualTypes);
            foreach ($arguments as $argument) {
                $proxies[$class][$argument] = true;
            }
        }

        // Magento merges plugins by target and name, so another module can disable one by name alone.
        $pluginTargets = [];
        foreach ($pluginsByName as $target => $byName) {
            foreach (array_diff_key($byName, $disabledPlugins[$target] ?? []) as $class) {
                $pluginTargets[$class][] = $target;
            }
        }

        $uniqueKeys = [];
        foreach ($constraints as $table => $byId) {
            // A disabled table is dropped with its keys; it stays declared.
            $uniqueKeys[$table] = [];
            foreach (isset($disabledTables[$table]) ? [] : array_diff_key($byId, $disabledConstraints) as $columns) {
                $columns = array_keys($columns);
                sort($columns);
                $uniqueKeys[$table][] = $columns;
            }
        }

        $listFields = ListFieldResolvers::fromSchemas($schemas);
        foreach ($listFields as $class => $field) {
            $listFields[self::baseOfVirtualType($class, $virtualTypes)] ??= $field;
        }

        foreach ([&$commands, &$cronJobs] as &$classes) {
            foreach (array_keys($classes) as $class) {
                $classes[self::baseOfVirtualType($class, $virtualTypes)] = true;
            }
        }
        unset($classes);

        return new ProjectIndex(
            $moduleCount,
            $proxies,
            $plugins,
            $observers,
            $views,
            $tables,
            $listFields,
            $pluginTargets,
            $commands,
            $cronJobs,
            array_map(static fn (array $methods): array => array_keys($methods), $webapiMethods),
            array_map(static fn (array $classes): array => array_keys($classes), $preferences),
            $layout[0],
            $layout[1],
            $uniqueKeys,
            $layout[2],
            $layout[3],
            $layout[4],
        );
    }

    /**
     * @param array<string, string> $virtualTypes
     */
    private static function baseOfVirtualType(string $class, array $virtualTypes): string
    {
        $seen = [];
        while (isset($virtualTypes[$class]) && !isset($seen[$class])) {
            $seen[$class] = true;
            $class = $virtualTypes[$class];
        }

        return $class;
    }

    private function load(string $path): ?DOMXPath
    {
        $content = @file_get_contents($path);
        if ($content === false || $content === '') {
            return null;
        }
        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument();
        $loaded = $document->loadXML($content, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return $loaded ? new DOMXPath($document) : null;
    }

    /**
     * @return list<DOMElement>
     */
    private function elements(DOMXPath $xpath, string $query, ?DOMElement $context = null): array
    {
        $nodes = $xpath->query($query, $context);
        $elements = [];
        foreach ($nodes === false ? [] : $nodes as $node) {
            if ($node instanceof DOMElement) {
                $elements[] = $node;
            }
        }

        return $elements;
    }

    private function xsiType(DOMElement $element): string
    {
        $type = $element->getAttributeNS(self::XSI, 'type');

        return $type !== '' ? $type : $element->getAttribute('xsi:type');
    }

    /**
     * disabled="true" or "1": the schema types it as xs:boolean.
     */
    private function isDisabled(DOMElement $element): bool
    {
        return in_array(strtolower(trim($element->getAttribute('disabled'))), ['true', '1'], true);
    }
}
