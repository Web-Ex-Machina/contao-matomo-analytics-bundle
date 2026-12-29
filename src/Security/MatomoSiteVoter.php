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

use Contao\BackendUser;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, int|string>
 */
class MatomoSiteVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === MatomoPermissions::USER_CAN_VIEW_SITE && is_numeric($subject);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();

        if (! $user instanceof BackendUser) {
            return false;
        }

        if ($user->isAdmin) {
            return true;
        }

        return \in_array((int) $subject, array_map(intval(...), (array) $user->matomo_sites), true);
    }
}
