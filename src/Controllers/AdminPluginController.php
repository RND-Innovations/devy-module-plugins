<?php

declare(strict_types=1);

namespace DeVy\Modules\Plugins\Controllers;

use DeVy\Core\Container;

use DeVy\Core\Http\{
    Controller,
    Request,
    Response
};

use DeVy\Core\Schema\SchemaForm;

use DeVy\Core\Persistence\JsonStore;

use DeVy\Core\Services\{
    ToastService,
    PathService
};

use DeVy\Modules\Plugins\Services\PluginManager;

class AdminPluginController extends Controller
{
    protected PluginManager $plugins;

    protected ToastService $toast;

    protected PathService $paths;

    protected SchemaForm $form;


    public function __construct(
        Container $container
    ) {
        parent::__construct($container);

        $this->plugins = $this->service(
            PluginManager::class
        );

        $this->toast = $this->service(
            ToastService::class
        );

        $this->paths = $this->service(
            PathService::class
        );

        $this->form = $this->service(
            SchemaForm::class
        );
    }


    /**
     * ----------------------------------------
     * Plugin List
     * ----------------------------------------
     */

    public function index(
        array $params,
        Request $request
    ): Response {

        return $this->view(
            '@Plugins/index.twig',
            [

                'page' => [
                    'title' => 'Plugins'
                ],

                'plugins' => $this->plugins->all()

            ]
        );
    }


    /**
     * ----------------------------------------
     * Enable / Disable Plugin
     * ----------------------------------------
     */

    public function toggle(
        array $params,
        Request $request
    ): Response {

        $folder = $request->input('folder');


        if (!$folder) {

            return $this->redirectRoute(
                'admin.plugins'
            );
        }


        $enabled = $request->input(
            'enabled',
            '0'
        ) === '1';


        $this->plugins->setEnabled(
            $folder,
            $enabled
        );


        $this->toast->add(
            'Plugin activity updated!',
            'success'
        );


        return $this->redirectRoute(
            'admin.plugins'
        );
    }


    /**
     * ----------------------------------------
     * Plugin Settings Page
     * ----------------------------------------
     */

    public function settings(
        array $params,
        Request $request
    ): Response {

        $slug = $params['plugin'] ?? null;


        if (!$slug) {

            return $this->redirectRoute(
                'admin.plugins'
            );
        }


        $pluginPath = $this->paths->plugins($slug);


        if (!is_dir($pluginPath)) {

            $this->toast->add(
                'Plugin not found',
                'error'
            );

            return $this->redirectRoute(
                'admin.plugins'
            );
        }


        /**
         * Get schema directly from plugin.json.
         */

        $schema =
            $this->plugins->getSchema($slug);


        if (!$schema) {

            $this->toast->add(
                'No settings available for this plugin',
                'error'
            );

            return $this->redirectRoute(
                'admin.plugins'
            );
        }


        /**
         * ----------------------------------------
         * Plugin Settings Store
         * ----------------------------------------
         */

        $settingsFile = $this->paths->pluginSettings($slug);

        $store = new JsonStore($settingsFile);


        /**
         * ----------------------------------------
         * Build Core Schema
         * ----------------------------------------
         *
         * The schema is already loaded from
         * plugin.json, so SchemaForm only needs
         * the schema itself.
         */

        $schema = $this->form->build(
            $store,
            'plugin.settings.' . $slug
        );


        /**
         * ----------------------------------------
         * VIEW
         * ----------------------------------------
         */

        return $this->view(
            '@Plugins/settings.twig',
            [

                'page' => [
                    'title' => 'Plugin Settings'
                ],

                'plugin' => $slug,

                'schema' => $schema,

                'settings' => $store->all(),

                'routes' => [
                    'save' => $this->router->route(
                        'admin.plugins.settings.save',
                        [
                            'plugin' => $slug
                        ]
                    )
                ]

            ]
        );
    }


    /**
     * ----------------------------------------
     * Save Plugin Settings
     * ----------------------------------------
     */

    public function saveSettings(
        array $params,
        Request $request
    ): Response {

        $slug = $params['plugin'] ?? null;


        if (!$slug) {

            return $this->redirectRoute(
                'admin.plugins'
            );
        }


        $pluginPath = $this->paths->plugins($slug);


        if (!is_dir($pluginPath)) {

            $this->toast->add(
                'Plugin not found',
                'error'
            );

            return $this->redirectRoute(
                'admin.plugins'
            );
        }


        /**
         * Verify that the plugin has
         * a schema in plugin.json.
         */

        $schema =
            $this->plugins->getSchema($slug);


        if (!$schema) {

            $this->toast->add(
                'No settings available for this plugin',
                'error'
            );

            return $this->redirectRoute(
                'admin.plugins'
            );
        }


        /**
         * ----------------------------------------
         * Plugin Settings Store
         * ----------------------------------------
         */

        $settingsFile = $this->paths->pluginSettings($slug);

        $this->paths->ensureDir(
            dirname($settingsFile)
        );

        $store = new JsonStore($settingsFile);



        /**
         * ----------------------------------------
         * Save Through Core SchemaForm
         * ----------------------------------------
         */

        /*
         * SchemaForm expects a schema hook.
         *
         * PluginManager registers the plugin
         * schema when getSchema() is called.
         */

        $this->form->save(
            $store,
            'plugin.settings.' . $slug,
            $request->input(
                'settings',
                []
            )
        );


        /**
         * ----------------------------------------
         * TOAST
         * ----------------------------------------
         */

        $this->toast->add(
            'Settings saved successfully!',
            'success'
        );


        /**
         * ----------------------------------------
         * REDIRECT
         * ----------------------------------------
         */

        return $this->redirectRoute(
            'admin.plugins.settings',
            [
                'plugin' => $slug
            ]
        );
    }
}
