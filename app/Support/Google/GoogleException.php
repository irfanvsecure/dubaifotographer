<?php

namespace App\Support\Google;

use RuntimeException;

/** A Google setup or API problem, worded so it can be shown to the site owner (no keys or tokens). */
class GoogleException extends RuntimeException
{
    /** Google's own error text, shortened, plus what usually causes that status */
    public static function api(string $api, string $error, int|string|null $status = null): self
    {
        $error = mb_substr(trim($error), 0, 500);
        $hint = match (true) {
            str_contains($error, 'has not been used') || str_contains($error, 'it is disabled') => "Enable the $api in the service account's Google Cloud project, wait a few minutes and try again.",
            str_contains($error, 'invalid_grant') => 'Google refused the key: it may be deleted or disabled, or the server clock is wrong.',
            in_array($status, [403, 'PERMISSION_DENIED'], true) => $api === 'Google Search Console API'
                ? 'Add the service account as a Restricted user of this exact property (Search Console > Settings > Users and permissions), and check GSC_SITE_URL.'
                : 'Add the service account as Viewer on this GA4 property (Admin > Property access management), and check GA4_PROPERTY_ID.',
            in_array($status, [404, 'NOT_FOUND'], true) => 'The property was not found: check the ID or URL in .env.',
            in_array($status, [429, 'RESOURCE_EXHAUSTED'], true) => 'The Google API quota is used up; try again later.',
            default => null,
        };

        return new self("$api error".($status ? " ($status)" : '').": $error".($hint ? " Likely cause: $hint" : ''));
    }
}
