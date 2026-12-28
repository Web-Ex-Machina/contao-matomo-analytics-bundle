<?php

declare(strict_types=1);

/*
 * Matomo Bundle for Contao Open Source CMS
 * @author     Web Ex Machina
 *
 * @see        https://github.com/Web-Ex-Machina/contao-matomo-analytics-bundle
 * @license    https://www.apache.org/licenses/LICENSE-2.0 Apache 2.0
 */

namespace WEM\MatomoBundle\Controller;

use Contao\CoreBundle\Controller\AbstractBackendController;
use Contao\PageModel;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use WEM\MatomoBundle\Exception\MatomoUnavailableException;
use WEM\MatomoBundle\Security\MatomoPermissions;
use WEM\MatomoBundle\Service\MatomoWrapper;

#[Route('%contao.backend.route_prefix%/{id}/matomo_analytics', name: self::class, requirements: ['id' => '\d+'], defaults: ['_scope' => 'backend'])]
class BackendMatomoController extends AbstractBackendController
{
    public function __construct(private readonly TranslatorInterface $translator) {}

    public function __invoke(int $id, MatomoWrapper $matomo): Response
    {
        $this->initializeContaoFramework();

        $objContent = PageModel::findById($id);

        if ($objContent === null || ! \in_array($objContent->type, ['root', 'rootfallback'], true)) {
            throw new NotFoundHttpException('Root page not found.');
        }

        $this->denyAccessUnlessGranted(MatomoPermissions::USER_CAN_VIEW_SITE, $id);

        $GLOBALS['TL_CSS'][] = '/bundles/matomo/css/style.css';

        $data = [
            'objContent' => $objContent,
            'dashboard_url' => MatomoWrapper::getBaseUrl($objContent),
            'title' => $this->translator->trans('contao_title', [], 'AnalyticsBundle') . ' ' . $objContent->title,
            'headline' => $this->translator->trans('contao_headline', [], 'AnalyticsBundle') . ' ' . $objContent->title,
            'error' => null,
            'browsers' => [],
            'insight' => [],
            'user_language' => [],
        ];

        try {
            $data['browsers'] = $matomo->request('DevicesDetection.getType', $objContent);
            $data['insight'] = $matomo->request('API.get', $objContent);
            $data['user_language'] = $matomo->request('UserLanguage.getLanguage', $objContent);
        } catch (MatomoUnavailableException) {
            $data['error'] = $this->translator->trans('error.unavailable', [], 'AnalyticsBundle');
        }

        return $this->render('@Contao/matomo_bundle/matomo.html.twig', $data);
    }
}
