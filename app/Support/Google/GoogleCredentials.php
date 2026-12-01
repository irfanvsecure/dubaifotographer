<?php

namespace App\Support\Google;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Google\Auth\HttpHandler\HttpHandlerFactory;
use Throwable;

/**
 * The service account key named by GOOGLE_APPLICATION_CREDENTIALS. It stays outside the project
 * and the web root. Its contents are only handed to the Google libraries: never log or return them.
 */
class GoogleCredentials
{
    public const ANALYTICS_SCOPE = 'https://www.googleapis.com/auth/analytics.readonly';

    public const SEARCH_CONSOLE_SCOPE = 'https://www.googleapis.com/auth/webmasters.readonly';

    public function __construct(private GoogleHttp $http) {}

    public function path(): string
    {
        return trim((string) config('services.google.credentials'));
    }

    /** The decoded key, checked to be the expected service account */
    public function key(): array
    {
        $path = $this->path();
        if ($path === '') {
            throw new GoogleException('GOOGLE_APPLICATION_CREDENTIALS is not set in .env (after setting it run php artisan config:cache).');
        }
        if (! @is_file($path)) {
            throw new GoogleException('There is no file at GOOGLE_APPLICATION_CREDENTIALS. Upload the shared service account key to this account\'s google-keys folder.');
        }
        if ($this->isPublic($path)) {
            throw new GoogleException('The key file is inside a public web folder. Move it outside the web root, to the google-keys folder in the account\'s home directory.');
        }
        if (! is_readable($path)) {
            throw new GoogleException('The key file exists but PHP cannot read it. Set the folder to 700 and the file to 600, owned by this cPanel user.');
        }

        $key = json_decode((string) file_get_contents($path), true);
        if (! is_array($key) || ($key['type'] ?? null) !== 'service_account' || empty($key['private_key']) || empty($key['client_email'])) {
            throw new GoogleException('The file at GOOGLE_APPLICATION_CREDENTIALS is not a service account JSON key.');
        }

        $expected = (string) config('services.google.service_account');
        if ($expected !== '' && $key['client_email'] !== $expected) {
            throw new GoogleException("The key belongs to {$key['client_email']}, but $expected is expected.");
        }

        return $key;
    }

    public function fetcher(string $scope): ServiceAccountCredentials
    {
        return new ServiceAccountCredentials($scope, $this->key());
    }

    /** Sign in only (no data is read); the access token is thrown away. */
    public function authenticate(string $scope): void
    {
        $credentials = $this->fetcher($scope);

        try {
            $token = $credentials->fetchAuthToken(HttpHandlerFactory::build($this->http->client()));
        } catch (Throwable $e) {
            throw GoogleException::api('Google sign-in', $e->getMessage());
        }
        if (empty($token['access_token'])) {
            throw new GoogleException('Google sign-in returned no access token.');
        }
    }

    private function isPublic(string $path): bool
    {
        $real = str_replace('\\', '/', (string) realpath($path));
        $public = str_replace('\\', '/', (string) realpath(public_path()));

        return str_contains($real, '/public_html/') || ($public !== '' && str_starts_with($real, $public.'/'));
    }
}
