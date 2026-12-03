<?php

namespace App\Helpers;

use Illuminate\Http\Request;

class RequestHelper
{
    /**
     * Get client IP address.
     */
    public static function ip(?Request $request = null): ?string
    {
        $request ??= request();

        return $request->ip();
    }

    /**
     * Get user agent.
     */
    public static function userAgent(?Request $request = null): ?string
    {
        $request ??= request();

        return $request->userAgent();
    }

    /**
     * Get device name.
     *
     * This is a basic user-agent classification,
     * not a guaranteed device identification.
     */
    public static function deviceName(?Request $request = null): string
    {
        $request ??= request();

        $userAgent = strtolower($request->userAgent() ?? '');

        if (str_contains($userAgent, 'ipad')) {
            return 'iPad';
        }

        if (str_contains($userAgent, 'iphone')) {
            return 'iPhone';
        }

        if (str_contains($userAgent, 'android')) {
            return 'Android Device';
        }

        if (str_contains($userAgent, 'windows')) {
            return 'Windows PC';
        }

        if (str_contains($userAgent, 'macintosh')) {
            return 'Mac';
        }

        if (str_contains($userAgent, 'linux')) {
            return 'Linux PC';
        }

        return 'Unknown Device';
    }

    /**
     * Get request metadata for session logging.
     */
    public static function metadata(?Request $request = null): array
    {
        $request ??= request();

        return [
            'ip_address' => self::ip($request),
            'user_agent' => self::userAgent($request),
            'device_name' => self::deviceName($request),
        ];
    }
}
