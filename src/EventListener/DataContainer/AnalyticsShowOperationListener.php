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
use Contao\Image;
use Contao\StringUtil;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Routing\RouterInterface;
use WEM\MatomoBundle\Controller\BackendMatomoController;
use WEM\MatomoBundle\Security\MatomoPermissions;

#[AsCallback(table: 'tl_page', target: 'list.operations.analytics.button')]
readonly class AnalyticsShowOperationListener
{
    public function __construct(
        private RouterInterface $router,
        private Security $security,
    ) {}

    public function __invoke(array $row, ?string $href, string $label, string $title, ?string $icon, string $attributes, string $table, array $rootRecordIds, ?array $childRecordIds, bool $circularReference, ?string $previous, ?string $next, DataContainer $dc): string
    {
        $isRoot = \in_array($row['type'] ?? '', ['root', 'rootfallback'], true);
        $isConfigured = (string) ($row['analytics_remote_id'] ?? '') !== '';

        if (! $isRoot || ! $isConfigured || ! $this->security->isGranted(MatomoPermissions::USER_CAN_VIEW_SITE, $row['id'])) {
            return '';
        }

        $image_light = Image::getHtml(src: '/bundles/matomo/img/reports-light.svg', alt: 'Analytics', attributes: 'class=color-scheme--light');
        $image_dark = Image::getHtml(src: '/bundles/matomo/img/reports-dark.svg', alt: 'Analytics', attributes: 'class=color-scheme--dark');
        $route = $this->router->generate(BackendMatomoController::class, ['id' => $row['id']]);

        return "<a href='" . $route . "' title='" . StringUtil::specialchars($title) . "' " . $attributes . '>' . $image_light . $image_dark . '</a>';
    }
}
