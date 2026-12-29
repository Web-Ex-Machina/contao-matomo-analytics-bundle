<?php

declare(strict_types=1);

/*
 * Matomo Bundle for Contao Open Source CMS
 * @author     Web Ex Machina
 *
 * @see        https://github.com/Web-Ex-Machina/contao-matomo-analytics-bundle
 * @license    https://www.apache.org/licenses/LICENSE-2.0 Apache 2.0
 */

namespace WEM\MatomoBundle\Tests\Service;

use Contao\PageModel;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;
use WEM\MatomoBundle\Exception\MatomoUnavailableException;
use WEM\MatomoBundle\Service\MatomoWrapper;
use WEM\UtilsBundle\Classes\Encryption;

class MatomoWrapperTest extends TestCase
{
    public function testTokenIsSentInBodyNotInUrl(): void
    {
        $captured = [];

        $client = new MockHttpClient(static function (string $method, string $url, array $options) use (&$captured): MockResponse {
            $captured = ['method' => $method, 'url' => $url, 'body' => $options['body']];

            return new MockResponse('{"nb_visits": 12}');
        });

        $result = $this->createWrapper($client)->request('API.get', $this->createPage());

        $this->assertSame(['nb_visits' => 12], $result);
        $this->assertSame('POST', $captured['method']);
        $this->assertStringStartsWith('https://stats.example.com/index.php?', $captured['url']);
        $this->assertStringNotContainsString('token_auth', $captured['url']);
        $this->assertStringContainsString('token_auth=secret-token', $captured['body']);
        $this->assertStringContainsString('idSite=4', $captured['body']);
    }

    public function testMatomoErrorPayloadThrows(): void
    {
        $client = new MockHttpClient(new MockResponse('{"result": "error", "message": "Bad token"}'));

        $this->expectException(MatomoUnavailableException::class);
        $this->expectExceptionMessage('Bad token');

        $this->createWrapper($client)->request('API.get', $this->createPage());
    }

    public function testNetworkFailureThrows(): void
    {
        $client = new MockHttpClient(static fn () => throw new TransportException('Connection timed out'));

        $this->expectException(MatomoUnavailableException::class);

        $this->createWrapper($client)->request('API.get', $this->createPage());
    }

    public function testServerErrorThrows(): void
    {
        $client = new MockHttpClient(new MockResponse('down', ['http_code' => 503]));

        $this->expectException(MatomoUnavailableException::class);

        $this->createWrapper($client)->request('API.get', $this->createPage());
    }

    public function testGetSites(): void
    {
        $client = new MockHttpClient(new MockResponse('[{"idsite": 1, "name": "Main"}, {"idsite": 4, "name": "Shop"}]'));

        $this->assertSame([1 => 'Main', 4 => 'Shop'], $this->createWrapper($client)->getSites($this->createPage()));
    }

    public function testUnconfiguredPageDoesNotCallMatomo(): void
    {
        $client = new MockHttpClient(static fn () => throw new \LogicException('Must not be called'));
        $page = $this->createPage(['analytics_remote_url' => '']);

        $this->assertSame([], $this->createWrapper($client)->getSites($page));
        $this->assertFalse(MatomoWrapper::isConfigured($page));

        $this->expectException(MatomoUnavailableException::class);

        $this->createWrapper($client)->request('API.get', $page);
    }

    private function createWrapper(MockHttpClient $client): MatomoWrapper
    {
        $encryption = $this->createStub(Encryption::class);
        $encryption->method('decrypt_b64')->willReturn('secret-token');

        return new MatomoWrapper($encryption, $client, new NullLogger());
    }

    private function createPage(array $data = []): PageModel
    {
        $page = $this->createStub(PageModel::class);
        $data += [
            'id' => 1,
            'analytics_remote_url' => 'https://stats.example.com/',
            'analytics_remote_api_key' => 'encrypted',
            'analytics_remote_id' => '4',
        ];

        $page->method('__get')->willReturnCallback(static fn (string $key) => $data[$key] ?? null);

        return $page;
    }
}
