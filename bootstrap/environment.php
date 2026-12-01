<?php

function env_value(string $name, string $default = ''): string
{
    $value = getenv($name);
    return $value === false ? (string) ($_ENV[$name] ?? $default) : $value;
}
