<?php

declare(strict_types=1);

/*
 * Matomo Bundle for Contao Open Source CMS
 * @author     Web Ex Machina
 *
 * @see        https://github.com/Web-Ex-Machina/contao-matomo-analytics-bundle
 * @license    https://www.apache.org/licenses/LICENSE-2.0 Apache 2.0
 */

namespace WEM\MatomoBundle\Tests\Security;

use Contao\BackendUser;
use Contao\FrontendUser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use WEM\MatomoBundle\Security\MatomoPermissions;
use WEM\MatomoBundle\Security\MatomoSiteVoter;

class MatomoSiteVoterTest extends TestCase
{
    public static function provideVotes(): iterable
    {
        yield 'admin sees every site' => [true, [], 7, VoterInterface::ACCESS_GRANTED];
        yield 'allowed site' => [false, ['3', '7'], 7, VoterInterface::ACCESS_GRANTED];
        yield 'other site' => [false, ['3'], 7, VoterInterface::ACCESS_DENIED];
        yield 'no permission set' => [false, null, 7, VoterInterface::ACCESS_DENIED];
        yield 'string subject' => [false, ['7'], '7', VoterInterface::ACCESS_GRANTED];
    }

    #[DataProvider('provideVotes')]
    public function testVote(bool $isAdmin, array|null $sites, int|string $subject, int $expected): void
    {
        $user = $this->createStub(BackendUser::class);
        $user->method('__get')->willReturnMap([
            ['isAdmin', $isAdmin],
            ['matomo_sites', $sites],
        ]);

        $token = new UsernamePasswordToken($user, 'contao_backend', ['ROLE_USER']);

        $this->assertSame($expected, (new MatomoSiteVoter())->vote($token, $subject, [MatomoPermissions::USER_CAN_VIEW_SITE]));
    }

    public function testAbstainsOnOtherAttributes(): void
    {
        $token = new UsernamePasswordToken($this->createStub(BackendUser::class), 'contao_backend', ['ROLE_USER']);

        $this->assertSame(VoterInterface::ACCESS_ABSTAIN, (new MatomoSiteVoter())->vote($token, 1, ['contao_user.pagemounts']));
    }

    public function testDeniesFrontendUsers(): void
    {
        $token = new UsernamePasswordToken($this->createStub(FrontendUser::class), 'contao_frontend', ['ROLE_MEMBER']);

        $this->assertSame(VoterInterface::ACCESS_DENIED, (new MatomoSiteVoter())->vote($token, 1, [MatomoPermissions::USER_CAN_VIEW_SITE]));
    }
}
