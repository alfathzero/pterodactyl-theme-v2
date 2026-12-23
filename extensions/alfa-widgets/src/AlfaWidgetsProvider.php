<?php

namespace AlfaWidgets;

use Pterodactyl\Extensions\ExtensionProvider;

class AlfaWidgetsProvider extends ExtensionProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        $this->registerApiRoutes();
    }
}
