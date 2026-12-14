<?php

return [
    // API exclusivamente Bearer. Blade conserva su propio guard de sesión.
    'guard' => [],
    'routes' => false,
    'expiration' => 120,
];
