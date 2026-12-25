<?php

declare(strict_types=1);

namespace AlfaAdminGuard;

use AlfaAdminGuard\Http\Middleware\GuardAdminApi;
use AlfaAdminGuard\Http\Middleware\GuardAdminWeb;
use Pterodactyl\Extensions\ExtensionProvider;

class AlfaAdminGuardProvider extends ExtensionProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom($this->extensionPath('config', 'alfa-admin-guard.php'), 'alfa-admin-guard');
    }

    public function boot(): void
    {
        $this->loadExtensionViews();
        $this->registerApiRoutes();

        $router = $this->app['router'];
        $router->pushMiddlewareToGroup('admin-api', GuardAdminApi::class);
        $router->pushMiddlewareToGroup('web', GuardAdminWeb::class);
    }
}
