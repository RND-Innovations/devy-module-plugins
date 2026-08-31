<?php

use DeVy\Core\Modules\ModuleContext;
use DeVy\Core\Plugins\PluginContext;

use DeVy\Modules\Plugins\Controllers\AdminPluginController;
use DeVy\Modules\Plugins\Services\PluginManager;

return [

/*
|--------------------------------------------------------------------------
| META
|--------------------------------------------------------------------------
*/

    'meta' => [
        'name' => 'Plugin Manager',
        'description' => 'Plugin and configuration management for DeVy sites.',        
        'version' => '1.0.0',
        'author' => 'RND Innovations',
        'website' => 'https://rndvn.com',
        'license' => 'MIT',
        'icon' => 'plugin',        
        'namespace' => 'DeVy\\Modules\\Plugins',
        'requires' => [
            'framework' => '^1.0',
            'modules' => ['Admin'],
            'php' => '^8.3'
        ]
    ],


/*
|--------------------------------------------------------------------------
| REGISTER
|--------------------------------------------------------------------------
*/

'register' => function (ModuleContext $ctx) {

    $c = $ctx->container();

    /*
    |--------------------------------------------------------------------------
    | SERVICES
    |--------------------------------------------------------------------------
    */

    $c->singleton(
        PluginContext::class,
        fn() => new PluginContext()
    );

    $c->singleton(PluginManager::class, fn($c) => new PluginManager(
        $ctx->app(),
        $ctx->hooks(),
        $ctx->path(),
        $c
    ));

    /*
    |--------------------------------------------------------------------------
    | CONTROLLERS
    |--------------------------------------------------------------------------
    */

    $ctx->controller(AdminPluginController::class);
},

/*
|--------------------------------------------------------------------------
| BOOT
|--------------------------------------------------------------------------
*/

'boot' => function (ModuleContext $ctx) {

    $config = $ctx->config();

    /*
    |--------------------------------------------------------------------------
    | ADMIN ROUTES (clean ModuleContext style)
    |--------------------------------------------------------------------------
    */

    $ctx->adminRoutes(function ($r) {

        $r->add([
            'name' => 'admin.plugins',
            'method' => 'GET',
            'uri' => '/plugins',
            'action' => [AdminPluginController::class, 'index'],
        ]);

        $r->add([
            'name' => 'admin.plugins.toggle',
            'method' => 'POST',
            'uri' => '/plugins/toggle',
            'action' => [AdminPluginController::class, 'toggle'],
        ]);

        $r->add([
            'name' => 'admin.plugins.settings',
            'method' => 'GET',
            'uri' => '/plugins/{plugin}/settings',
            'action' => [AdminPluginController::class, 'settings'],
        ]);

        $r->add([
            'name' => 'admin.plugins.settings.save',
            'method' => 'POST',
            'uri' => '/plugins/{plugin}/settings',
            'action' => [AdminPluginController::class, 'saveSettings'],
        ]);
    });

    /*
    |--------------------------------------------------------------------------
    | ADMIN NAVIGATION (now supports grouping cleanly)
    |--------------------------------------------------------------------------
    */

    $ctx->addAdminNavigation(
        'Plugins',
        'admin.plugins',
        'plugin',
        5,
        'admin.plugins'
    );


    /*
    |--------------------------------------------------------------------------
    | LOAD PLUGINS
    |--------------------------------------------------------------------------
    */

    $ctx->get(PluginManager::class)->load();

}
];