<?php

declare(strict_types=1);

/*
 * Matomo Bundle for Contao Open Source CMS
 * @author     Web Ex Machina
 *
 * @see        https://github.com/Web-Ex-Machina/contao-matomo-analytics-bundle
 * @license    https://www.apache.org/licenses/LICENSE-2.0 Apache 2.0
 */

namespace WEM\MatomoBundle\Security;

final class MatomoPermissions
{
    /**
     * Access is granted if the current user may view the statistics of the given root
     * page. Subject must be a root page ID from tl_page.
     */
    public const USER_CAN_VIEW_SITE = 'contao_user.matomo_sites';
}
