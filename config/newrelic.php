<?php

return [
    'enabled' => env('NEW_RELIC_ENABLED', true),
    'ignore_routes' => ['up'],
    'override_ini' => env('NEW_RELIC_OVERRIDE_INI', false),
    'application_name' => env('NEW_RELIC_APPNAME', ''),
    'license' => env('NEW_RELIC_LICENSE', ''),
];
