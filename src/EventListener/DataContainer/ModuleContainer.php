<?php

declare(strict_types=1);

/*
 * Matomo Bundle for Contao Open Source CMS
 * @author     Web Ex Machina
 *
 * @see        https://github.com/Web-Ex-Machina/contao-matomo-analytics-bundle
 * @license    https://www.apache.org/licenses/LICENSE-2.0 Apache 2.0
 */

namespace WEM\MatomoBundle\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\Message;
use Contao\PageModel;
use Symfony\Contracts\Translation\TranslatorInterface;
use WEM\MatomoBundle\Exception\MatomoUnavailableException;
use WEM\MatomoBundle\Service\MatomoWrapper;

readonly class ModuleContainer
{
    public function __construct(
        private MatomoWrapper $matomo,
        private TranslatorInterface $translator,
    ) {}

    #[AsCallback(table: 'tl_page', target: 'fields.analytics_remote_id.options')]
    public function getWebsites(?DataContainer $dc = null): array
    {
        if (! $dc?->id || null === ($page = PageModel::findById($dc->id))) {
            return [];
        }

        try {
            return $this->matomo->getSites($page);
        } catch (MatomoUnavailableException $e) {
            Message::addError($this->translator->trans('error.sites_unavailable', ['%error%' => $e->getMessage()], 'AnalyticsBundle'));

            // Keep the saved site selectable while Matomo is down
            $current = (string) $page->analytics_remote_id;

            return $current !== '' ? [$current => $current] : [];
        }
    }

    /**
     * Root pages, used to grant Matomo access per site to users and groups.
     */
    #[AsCallback(table: 'tl_user', target: 'fields.matomo_sites.options')]
    #[AsCallback(table: 'tl_user_group', target: 'fields.matomo_sites.options')]
    public function getRootPages(): array
    {
        $options = [];

        foreach (PageModel::findBy(["tl_page.type IN ('root', 'rootfallback')"], [], ['order' => 'tl_page.sorting']) ?? [] as $root) {
            $options[$root->id] = $root->title . ($root->dns ? ' (' . $root->dns . ')' : '');
        }

        return $options;
    }
}
