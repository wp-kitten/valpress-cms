<?php

namespace App\Core;

use GuzzleHttp\Client;
use Illuminate\Support\Facades\Cache;
use Throwable;

class ValPressApi
{
    protected string $apiUrl;

    public function __construct()
    {
        $this->apiUrl = valpress()->apiUrl();
    }

    /**
     * Get the license key for a specific product from stored user licenses.
     *
     * @param string $slug
     * @return string|null
     */
    public function getLicenseKey( string $slug ): ?string
    {
        $licenses = get_option( 'valpress_marketplace_licenses', [] );
        foreach ( $licenses as $license ) {
            if ( $license[ 'product_slug' ] === $slug ) {
                return $license[ 'license_key' ];
            }
        }
        return null;
    }

    /**
     * Check if a product has an active subscription or is purchased.
     *
     * @param string $slug Product slug
     * @param string $type Product type (plugin or theme)
     * @return bool
     */
    public function hasActiveSubscription( string $slug, string $type = ValPress::TYPE_PLUGIN ): bool
    {
        $licenseKey = $this->getLicenseKey( $slug );

        if ( empty( $licenseKey ) ) {
            return false;
        }

        $cacheKey = "valpress_sub_{$type}_{$slug}";

        return Cache::remember( $cacheKey, now()->addHours( 4 ), function () use ( $slug, $type, $licenseKey ) {
            try {
                $verify = (bool)config( 'valpress.verify_ssl', true );
                if ( isLocalhost() ) {
                    $verify = false;
                }

                $client = new Client( [
                    'timeout' => 5.0,
                    'http_errors' => false,
                    'verify' => $verify,
                ] );

                $response = $client->post( "{$this->apiUrl}/api/v1/subscription/check", [
                    'json' => [
                        'type' => $type,
                        'slug' => $slug,
                        'license_key' => $licenseKey,
                        'site_url' => config( 'app.url' ),
                    ],
                    'headers' => [
                        'Accept' => 'application/json',
                    ],
                ] );

                if ( $response->getStatusCode() === 200 ) {
                    $data = json_decode( (string)$response->getBody(), true );
                    return (bool)( $data[ 'data' ][ 'active' ] ?? false );
                }
            }
            catch ( Throwable $e ) {
                // Log the error or handle it as needed
            }

            return false;
        } );
    }
}
