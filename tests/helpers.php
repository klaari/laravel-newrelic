<?php

if (!function_exists('config')) {
    function config($key = null, $default = null)
    {
        if (!isset($GLOBALS['__config'])) {
            $GLOBALS['__config'] = [];
        }
        
        if (is_null($key)) {
            return $GLOBALS['__config'];
        }
        
        if (is_array($key)) {
            $GLOBALS['__config'] = array_merge($GLOBALS['__config'], $key);
            return;
        }
        
        return $GLOBALS['__config'][$key] ?? $default;
    }
}
