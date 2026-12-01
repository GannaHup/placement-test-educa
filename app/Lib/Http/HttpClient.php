<?php

namespace Orderly\Lib\Http;

use Orderly\Infrastructure\Problem;

class HttpClient
{
    public function request(string $method, string $url, array $headers, string $body = ''): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => 9,
            CURLOPT_FOLLOWLOCATION => false
        ]);
        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $response = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($response === false) {
            throw new Problem('The remote service is temporarily unavailable. Please try again.', 503);
        }
        return [$code, json_decode($response, true)];
    }
}
