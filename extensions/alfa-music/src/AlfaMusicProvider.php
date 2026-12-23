<?php

namespace AlfaMusic;

use Pterodactyl\Extensions\ExtensionProvider;

class AlfaMusicProvider extends ExtensionProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $this->registerApiRoutes();
        $this->registerAuthenticatedWebRoutes($this->extensionPath('routes', 'web.php'));
    }
}
