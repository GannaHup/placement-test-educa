<?php

namespace Orderly\Lib\Http;

final class FormInput
{
    public static function text(array $data, string $key): string
    {
        return isset($data[$key]) && is_string($data[$key]) ? $data[$key] : '';
    }
}
