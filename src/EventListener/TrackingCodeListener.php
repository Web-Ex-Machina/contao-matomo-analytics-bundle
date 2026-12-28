<?php

declare(strict_types=1);

/*
 * Matomo Bundle for Contao Open Source CMS
 * @author     Web Ex Machina
 *
 * @see        https://github.com/Web-Ex-Machina/contao-matomo-analytics-bundle
 * @license    https://www.apache.org/licenses/LICENSE-2.0 Apache 2.0
 */

namespace WEM\MatomoBundle\EventListener;

use Contao\CoreBundle\DependencyInjection\Attribute\AsHook;
use Contao\CoreBundle\Event\LayoutEvent;
use Contao\CoreBundle\Routing\ResponseContext\Csp\CspHandler;
use Contao\CoreBundle\Routing\ResponseContext\ResponseContextAccessor;
use Contao\CoreBundle\Security\Authentication\Token\TokenChecker;
use Contao\LayoutModel;
use Contao\PageModel;
use Contao\PageRegular;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Twig\Environment;
use WEM\MatomoBundle\Service\MatomoWrapper;

/**
 * Adds the Matomo tracking code once per page, for both legacy (PageRegular) and
 * modern Twig page layouts.
 */
class TrackingCodeListener
{
    public function __construct(
        private readonly Environment $twig,
        private readonly ResponseContextAccessor $responseContextAccessor,
        private readonly TokenChecker $tokenChecker,
    ) {}

    #[AsHook('generatePage')]
    public function onGeneratePage(PageModel $page, LayoutModel $layout, PageRegular $pageRegular): void
    {
        $this->addTrackingCode($page);
    }

    #[AsEventListener]
    public function onLayout(LayoutEvent $event): void
    {
        $this->addTrackingCode($event->getPage());
    }

    private function addTrackingCode(PageModel $page): void
    {
        if ($this->tokenChecker->isPreviewMode()) {
            return;
        }

        $root = PageModel::findById($page->rootId);

        if ($root === null || ! MatomoWrapper::isConfigured($root)) {
            return;
        }

        $url = MatomoWrapper::getBaseUrl($root);

        $GLOBALS['TL_HEAD']['matomo_tracking'] = $this->twig->render('@Contao/matomo_bundle/tracking_code.html.twig', [
            'url' => $url,
            'site_id' => (int) $root->analytics_remote_id,
            'nonce' => $this->allowInCsp($url),
        ]);
    }

    /**
     * Whitelist the Matomo host when a CSP is active and return the script nonce.
     */
    private function allowInCsp(string $url): ?string
    {
        $responseContext = $this->responseContextAccessor->getResponseContext();

        if (! $responseContext?->has(CspHandler::class)) {
            return null;
        }

        $csp = $responseContext->get(CspHandler::class);
        $parts = parse_url($url);
        $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');

        foreach (['script-src', 'connect-src', 'img-src'] as $directive) {
            $csp->addSource($directive, $origin);
        }

        return $csp->getNonce('script-src');
    }
}
