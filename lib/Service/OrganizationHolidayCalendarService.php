<?php

declare(strict_types=1);

namespace OCA\FlzUrlaub\Service;

use OCA\FlzOrganization\PublicApi\V1\HolidayCalendarProvider;
use OCP\App\IAppManager;
use OCP\Server;
use Psr\Log\LoggerInterface;

/** Lazy public-V1 holiday projection from the standalone organization runtime. */
class OrganizationHolidayCalendarService
{
    private const PROVIDER_APP_ID = 'flz_organization';
    private const SUPPORTED_CONTRACT_VERSION = '1.0';

    public function __construct(
        private IAppManager $apps,
        private LoggerInterface $logger,
    )
    {
    }

    /** @return array<string,mixed>|null */
    public function forYear(int $year): ?array
    {
        if ($year < 2000 || $year > 2100)
        {
            throw new \InvalidArgumentException('Jahr ist ungültig.');
        }

        try
        {
            if (!in_array(self::PROVIDER_APP_ID, $this->apps->getEnabledApps(), true))
            {
                return null;
            }
        }
        catch (\Throwable $error)
        {
            $this->logFailure($error);
            return null;
        }

        if (!class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\Contract')
            || !class_exists('OCA\\FlzOrganization\\PublicApi\\V1\\HolidayCalendarProvider'))
        {
            return null;
        }

        try
        {
            if (!\OCA\FlzOrganization\PublicApi\V1\Contract::supports(self::SUPPORTED_CONTRACT_VERSION))
            {
                return null;
            }
        }
        catch (\Throwable $error)
        {
            $this->logFailure($error);
            return null;
        }

        try
        {
            $provider = $this->resolveProvider();
            $snapshot = $provider->calendar($year);
            if ($snapshot->contractVersion() !== self::SUPPORTED_CONTRACT_VERSION || !$snapshot->isUsable())
            {
                return null;
            }
            return $snapshot->toArray();
        }
        catch (\Throwable $error)
        {
            $this->logFailure($error);
            return null;
        }
    }

    protected function resolveProvider(): HolidayCalendarProvider
    {
        $provider = Server::get('OCA\\FlzOrganization\\PublicApi\\V1\\HolidayCalendarProvider');
        if (!$provider instanceof \OCA\FlzOrganization\PublicApi\V1\HolidayCalendarProvider)
        {
            throw new \UnexpectedValueException('Holiday V1 provider is not resolvable.');
        }
        return $provider;
    }

    private function logFailure(\Throwable $error): void
    {
        $this->logger->warning(
            'Urlaubsplanung holiday snapshot unavailable',
            [
                'app' => 'flzurlaub',
                'provider' => self::PROVIDER_APP_ID,
                'exceptionClass' => $error::class,
            ],
        );
    }
}
