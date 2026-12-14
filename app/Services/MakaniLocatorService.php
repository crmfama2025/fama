<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use SoapClient;
use GuzzleHttp\TransferStats;

class MakaniLocatorService
{
    /**
     * Get Makani coordinates and details from Makani SOAP API.
     */
    public function fromMakani(string $makani): array
    {
        $digits = preg_replace('/\D+/', '', $makani);

        if (strlen($digits) !== 10) {
            throw ValidationException::withMessages([
                'makani_number' => 'Makani number must be 10 digits.',
            ]);
        }

        $formatted = substr($digits, 0, 5) . ' ' . substr($digits, 5);

        try {
            $client = new SoapClient(
                config('services.makani.url') . '?wsdl',
                [
                    'connection_timeout' => 15,
                    'exceptions'         => true,
                    'cache_wsdl'         => WSDL_CACHE_DISK,
                ]
            );

            $result = $client->GetMakaniDetails([
                'makanino' => $formatted,
                'remarks'  => 'Property verification',
            ]);
        } catch (\Throwable $e) {

            Log::error('Makani API error', [
                'makani' => $formatted,
                'error'  => $e->getMessage(),
            ]);

            throw ValidationException::withMessages([
                // 'makani_number' => 'Could not connect to the Makani service.',
                        'makani_number' => $e->getMessage(),

            ]);
        }

        $raw = $result->GetMakaniDetailsResult ?? null;

        $json = is_string($raw)
            ? json_decode($raw, true)
            : null;

        Log::info('Makani raw response', [
            'makani' => $formatted,
            'raw'    => $raw,
        ]);

        [$lat, $lng] = $this->extractLatLng($json);

        if ($lat === null || $lng === null) {
            throw ValidationException::withMessages([
                'makani_number' => 'Could not find this Makani number or its coordinates.',
            ]);
        }

        return [
            'lat'     => $lat,
            'lng'     => $lng,
            'details' => $json,
        ];
    }


    /**
     * Get coordinates from Google Maps URL.
     *
     * Supports:
     * 1. Google Maps URL containing @latitude,longitude
     * 2. Google Maps URL containing !3d latitude !4d longitude
     * 3. Google Maps URL containing ?q=latitude,longitude
     * 4. Google Maps URL containing ?ll=latitude,longitude
     * 5. Shortened Google Maps URLs after redirect resolution.
     */
    public function fromLink(string $url): array
    {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw ValidationException::withMessages([
                'location_link' => 'Please provide a valid Google Maps link.',
            ]);
        }

        $host = strtolower(parse_url($url, PHP_URL_HOST) ?? '');

        $allowedHosts = [
            'google.com',
            'www.google.com',
            'maps.google.com',
            'maps.google.ae',
            'google.ae',
            'maps.app.goo.gl',
            'goo.gl',
        ];

        if (!in_array($host, $allowedHosts, true)) {
            throw ValidationException::withMessages([
                'location_link' => 'Please provide a supported Google Maps link.',
            ]);
        }

        // First try extracting coordinates directly from the URL.
        $coordinates = $this->extractCoordinatesFromUrl($url);

        if ($coordinates !== null) {
            return $coordinates;
        }

        // If coordinates are not present, resolve the shortened URL.
        try {

            $finalUrl = $url;

            Http::withOptions([
                'allow_redirects' => true,
                'on_stats' => function (TransferStats $stats) use (&$finalUrl) {
                    $finalUrl = (string) $stats->getEffectiveUri();
                },
            ])
                ->timeout(15)
                ->get($url)
                ->throw();

            $finalHost = strtolower(parse_url($finalUrl, PHP_URL_HOST) ?? '');

            $allowedFinalHosts = [
                'google.com',
                'www.google.com',
                'maps.google.com',
                'maps.google.ae',
                'google.ae',
            ];

            if (!in_array($finalHost, $allowedFinalHosts, true)) {
                throw new \RuntimeException('Unexpected redirect destination.');
            }

            $coordinates = $this->extractCoordinatesFromUrl($finalUrl);

            if ($coordinates !== null) {
                return $coordinates;
            }
        } catch (\Throwable $e) {

            Log::error('Google Maps link resolution failed', [
                'url'   => $url,
                'error' => $e->getMessage(),
            ]);
        }

        throw ValidationException::withMessages([
            'location_link' => 'Could not extract coordinates from this Google Maps link. Please share a location link containing a map pin.',
        ]);
    }


    /**
     * Extract latitude and longitude from Google Maps URL.
     */
    private function extractCoordinatesFromUrl(string $url): ?array
    {
        $patterns = [
            // Example: @25.2048,55.2708,15z
            '/@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/',

            // Example: !3d25.2048!4d55.2708
            '/!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/',

            // Example: 3d25.2048!4d55.2708
            '/3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/',
        ];

        foreach ($patterns as $pattern) {

            if (preg_match($pattern, $url, $matches)) {

                $lat = (float) $matches[1];
                $lng = (float) $matches[2];

                return $this->validateCoordinates($lat, $lng);
            }
        }

        // Check query parameters: q, ll, query, center
        $queryString = parse_url($url, PHP_URL_QUERY);

        if ($queryString) {

            parse_str($queryString, $params);

            foreach (['q', 'll', 'query', 'center'] as $key) {

                if (!empty($params[$key])) {

                    $value = $params[$key];

                    if (preg_match(
                        '/(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)/',
                        $value,
                        $matches
                    )) {

                        $lat = (float) $matches[1];
                        $lng = (float) $matches[2];

                        return $this->validateCoordinates($lat, $lng);
                    }
                }
            }
        }

        return null;
    }


    /**
     * Validate latitude and longitude.
     */
    private function validateCoordinates(float $lat, float $lng): ?array
    {
        if (
            $lat < -90 || $lat > 90 ||
            $lng < -180 || $lng > 180
        ) {
            return null;
        }

        return [
            'lat' => $lat,
            'lng' => $lng,
        ];
    }


    /**
     * Extract coordinates from Makani API response.
     */
    private function extractLatLng($json): array
    {
        $lat = null;
        $lng = null;

        if (!is_array($json)) {
            return [null, null];
        }

        array_walk_recursive($json, function ($value, $key) use (&$lat, &$lng) {

            $key = strtoupper((string) $key);

            if (
                in_array($key, ['LAT', 'LATITUDE']) &&
                is_numeric($value)
            ) {
                $lat = (float) $value;
            }

            if (
                in_array($key, ['LNG', 'LON', 'LONG', 'LONGITUDE']) &&
                is_numeric($value)
            ) {
                $lng = (float) $value;
            }

            if ($key === 'LATLNG' && is_string($value)) {

                $coordinates = explode(',', $value);

                if (
                    count($coordinates) === 2 &&
                    is_numeric(trim($coordinates[0])) &&
                    is_numeric(trim($coordinates[1]))
                ) {
                    $lat = (float) trim($coordinates[0]);
                    $lng = (float) trim($coordinates[1]);
                }
            }
        });

        if ($lat === null || $lng === null) {
            return [null, null];
        }

        if (
            $lat < -90 || $lat > 90 ||
            $lng < -180 || $lng > 180
        ) {
            return [null, null];
        }

        return [$lat, $lng];
    }


    public function distanceMeters(array $a, array $b): int
    {
        $r = 6371000;

        $dLat = deg2rad($b['lat'] - $a['lat']);
        $dLng = deg2rad($b['lng'] - $a['lng']);

        $h = sin($dLat / 2) ** 2
            + cos(deg2rad($a['lat']))
            * cos(deg2rad($b['lat']))
            * sin($dLng / 2) ** 2;

        return (int) round(
            2 * $r * asin(sqrt($h))
        );
    }
}
