<?php

declare(strict_types=1);

namespace DeVy\Modules\Plugins\Services;

use DeVy\Core\Container;
use DeVy\Core\Application;

use DeVy\Core\Services\{
    HookManager,
    PathService
};

use DeVy\Core\Plugins\PluginAPI;
use DeVy\Core\Persistence\JsonStore;

class PluginManager
{
    private Application $app;

    private HookManager $hooks;

    private PathService $paths;

    private Container $container;

    private array $runtimeErrors = [];


    public function __construct(
        Application $app,
        HookManager $hooks,
        PathService $paths,
        Container $container
    ) {
        $this->app  = $app;

        $this->hooks = $hooks;

        $this->paths = $paths;

        $this->container = $container;
    }


    /**
     * ----------------------------------------
     * RUNTIME ERRORS
     * ----------------------------------------
     */

    public function getRuntimeErrors(): array
    {
        return $this->runtimeErrors;
    }


    /**
     * ----------------------------------------
     * PLUGIN SETTINGS SCHEMA
     * ----------------------------------------
     */

    public function getSchema(string $slug): ?array
    {
        foreach ($this->all() as $plugin) {

            if ($plugin['slug'] !== $slug) {
                continue;
            }

            $schema = $plugin['settings_schema'] ?? null;

            return is_array($schema)
                ? $schema
                : null;
        }

        return null;
    }


    /**
     * ----------------------------------------
     * REGISTER PLUGIN SCHEMA
     * ----------------------------------------
     */

    public function registerSchema(string $slug): ?array
    {
        $schema = $this->getSchema($slug);

        if (!is_array($schema)) {
            return null;
        }

        $this->hooks->add(
            $this->schemaHook($slug),
            function (array $current) use ($schema): array {
                return array_replace_recursive(
                    $current,
                    $schema
                );
            }
        );

        return $schema;
    }


    /**
     * ----------------------------------------
     * SCHEMA HOOK
     * ----------------------------------------
     */

    public function schemaHook(string $slug): string
    {
        return 'plugin.settings.' . $slug;
    }


    /**
     * ----------------------------------------
     * LOAD ACTIVE PLUGINS
     * ----------------------------------------
     */

    public function load(): void
    {
        foreach ($this->all() as $plugin) {

            if ($plugin['status'] !== 'ok') {
                continue;
            }

            /**
             * Configuration
             *
             * Register settings schema even when
             * the plugin itself is disabled.
             */
            $this->registerSchema(
                $plugin['slug']
            );


            /**
             * Runtime is only available when enabled.
             */
            if (!$plugin['enabled']) {
                continue;
            }


            $bootFile =
                $plugin['_path'] . '/plugin.php';


            if (!file_exists($bootFile)) {

                $this->runtimeErrors[$plugin['name']] =
                    'plugin.php must return callable';

                continue;
            }


            try {

                $callback = require $bootFile;


                if (!is_callable($callback)) {
                    continue;
                }


                /**
                 * Sandbox API
                 */

                $api = $this->container->get(
                    PluginAPI::class
                );


                /**
                 * Plugin executes
                 */

                $callback($api);


                /**
                 * Load plugin settings.
                 */

                $settingsFile = $this->paths->pluginSettings($plugin['slug']);

                $values = [];


                if (file_exists($settingsFile)) {

                    $store = new JsonStore(
                        $settingsFile
                    );

                    $values = $store->all();
                }


                $api->setValues($values);


                /**
                 * IMPORT FILTERS
                 */

                foreach ($api->filters() as $filter) {

                    $this->hooks->add(
                        $filter['hook'],
                        $filter['callback'],
                        $filter['priority']
                    );
                }


                /**
                 * IMPORT ACTIONS
                 */

                foreach ($api->actions() as $action) {

                    $this->hooks->on(
                        $action['hook'],
                        $action['callback'],
                        $action['priority']
                    );
                }


                /**
                 * IMPORT RENDERS
                 */

                foreach ($api->renders() as $render) {

                    $this->hooks->on(
                        $render['hook'],
                        $render['callback'],
                        $render['priority']
                    );
                }


                /**
                 * Register plugin schema.
                 *
                 * Schema is stored directly
                 * inside plugin.json.
                 */

                $this->registerSchema(
                    $plugin['slug']
                );

            } catch (\Throwable $e) {

                $this->runtimeErrors[$plugin['name']] =
                    $e->getMessage();

                error_log(
                    "[Plugin Error] {$plugin['name']}: "
                    . $e->getMessage()
                );

                continue;
            }
        }
    }


    /**
     * ----------------------------------------
     * LIST ALL PLUGINS
     * ----------------------------------------
     */

    public function all(): array
    {
        $pluginsPath =
            $this->paths->plugins();

        $list = [];


        if (!is_dir($pluginsPath)) {
            return [];
        }


        foreach (scandir($pluginsPath) as $folder) {

            if (
                $folder === '.' ||
                $folder === '..'
            ) {
                continue;
            }


            $pluginPath =
                $pluginsPath . '/' . $folder;


            if (!is_dir($pluginPath)) {
                continue;
            }


            $plugin = [

                'name' => $folder,
                'slug' => $folder,
                'version' => null,
                'enabled' => false,
                'description' => null,
                'settings_schema' => null,
                'status' => 'broken',
                'issues' => [],
                '_path' => $pluginPath,
                '_folder' => $folder
            ];


            if (isset($this->runtimeErrors[$folder])) {

                $plugin['issues'][] =
                    $this->runtimeErrors[$folder];

                $list[] = $plugin;

                continue;
            }


            /**
             * ----------------------------------------
             * plugin.json
             * ----------------------------------------
             */

            $configFile =
                $pluginPath . '/plugin.json';


            if (!file_exists($configFile)) {

                $plugin['issues'][] =
                    'Missing plugin.json';

                $list[] = $plugin;

                continue;
            }


            try {

                $store = new JsonStore(
                    $configFile
                );

                $config = $store->all();

            } catch (\Throwable $e) {

                $plugin['issues'][] =
                    'Invalid JSON';

                $list[] = $plugin;

                continue;
            }


            if (!is_array($config)) {

                $plugin['issues'][] =
                    'Invalid JSON';

                $list[] = $plugin;

                continue;
            }


            $config['slug'] =
                $config['slug'] ?? $folder;


            $plugin = array_merge(
                $plugin,
                $config
            );


            /**
             * ----------------------------------------
             * plugin.php
             * ----------------------------------------
             */

            if (!file_exists(
                $pluginPath . '/plugin.php'
            )) {

                $plugin['issues'][] =
                    'Missing plugin.php';
            }


            /**
             * ----------------------------------------
             * CORE VERSION
             * ----------------------------------------
             */

            $coreVersion = $this->app->version();


            if (isset($config['requires'])) {

                if (
                    !version_compare(
                        $coreVersion,
                        $config['requires'],
                        '>='
                    )
                ) {

                    $plugin['issues'][] =
                        'Incompatible with core version';
                }
            }


            $plugin['status'] =
                empty($plugin['issues'])
                    ? 'ok'
                    : 'broken';


            $list[] = $plugin;
        }


        return $list;
    }


    /**
     * ----------------------------------------
     * ENABLE / DISABLE
     * ----------------------------------------
     */

    public function setEnabled(
        string $folder,
        bool $enabled
    ): bool {

        $pluginPath =
            $this->paths->plugins() . '/' . $folder;


        $configFile =
            $pluginPath . '/plugin.json';


        if (!file_exists($configFile)) {
            return false;
        }


        try {

            $store = new JsonStore(
                $configFile
            );

            $store->set(
                'enabled',
                $enabled
            );

            return $store->save();

        } catch (\Throwable $e) {

            $this->runtimeErrors[$folder] =
                $e->getMessage();

            error_log(
                "[Plugin Config Error] {$folder}: "
                . $e->getMessage()
            );

            return false;
        }
    }
}
