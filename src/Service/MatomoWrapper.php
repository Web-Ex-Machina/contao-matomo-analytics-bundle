<?php

declare(strict_types=1);

/*
 * Matomo Bundle for Contao Open Source CMS
 * @author     Web Ex Machina
 *
 * @see        https://github.com/Web-Ex-Machina/contao-matomo-analytics-bundle
 * @license    https://www.apache.org/licenses/LICENSE-2.0 Apache 2.0
 */

namespace WEM\MatomoBundle\Service;

use Contao\PageModel;
use Psr\Log\LoggerInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use WEM\MatomoBundle\Exception\MatomoUnavailableException;
use WEM\UtilsBundle\Classes\Encryption;

class MatomoWrapper
{
    private const TIMEOUT = 5;

    public function __construct(
        private readonly Encryption $encryption,
        private readonly HttpClientInterface $client,
        private readonly LoggerInterface $logger,
    ) {}

    public static function isConfigured(PageModel $page): bool
    {
        return self::hasCredentials($page) && (string) $page->analytics_remote_id !== '';
    }

    public static function hasCredentials(PageModel $page): bool
    {
        return (string) $page->analytics_remote_api_key !== ''
            && filter_var($page->analytics_remote_url, FILTER_VALIDATE_URL) !== false;
    }

    public static function getBaseUrl(PageModel $page): string
    {
        return rtrim((string) $page->analytics_remote_url, '/');
    }

    /**
     * Call a reporting API method for the site linked to the root page.
     *
     * @throws MatomoUnavailableException
     */
    public function request(string $method, PageModel $page): array
    {
        if (! self::isConfigured($page)) {
            throw new MatomoUnavailableException('Analytics API not initialized.');
        }

        return $this->call(
            $page,
            $method,
            [
                'idSite' => $page->analytics_remote_id,
                'period' => 'month',
                'date' => 'today',
                'language' => $GLOBALS['TL_LANGUAGE'] ?? 'en',
            ],
        );
    }

    /**
     * List the sites the API key can view, as [idsite => name].
     *
     * @throws MatomoUnavailableException
     */
    public function getSites(PageModel $page): array
    {
        if (! self::hasCredentials($page)) {
            return [];
        }

        $list = [];

        foreach ($this->call($page, 'SitesManager.getSitesWithAtLeastViewAccess') as $site) {
            $list[$site['idsite']] = $site['name'];
        }

        return $list;
    }

    /**
     * The token is sent in the POST body so that it never shows up in URLs or server
     * access logs.
     */
    private function call(PageModel $page, string $method, array $params = []): array
    {
        try {
            $data = $this->client->request(
                'POST',
                self::getBaseUrl($page) . '/index.php',
                [
                    'timeout' => self::TIMEOUT,
                    'max_duration' => self::TIMEOUT * 2,
                    'query' => [
                        'module' => 'API',
                        'method' => $method,
                        'format' => 'JSON',
                    ],
                    'body' => ['token_auth' => $this->encryption->decrypt_b64($page->analytics_remote_api_key)] + $params,
                ],
            )->toArray();
        } catch (ExceptionInterface $e) {
            $this->logger->error(\sprintf('Matomo API call "%s" failed for root page %s: %s', $method, $page->id, $e->getMessage()));

            throw new MatomoUnavailableException($e->getMessage(), 0, $e);
        }

        // Matomo answers errors with a 200 status code
        if ('error' === ($data['result'] ?? null)) {
            $this->logger->error(\sprintf('Matomo API call "%s" returned an error for root page %s: %s', $method, $page->id, $data['message'] ?? ''));

            throw new MatomoUnavailableException($data['message'] ?? 'Matomo API error');
        }

        return $data;
    }
}
