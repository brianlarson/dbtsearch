<?php

namespace modules\portal\services;

use Craft;
use craft\base\Component;
use craft\elements\Entry;
use DateTimeInterface;

class DirectoryListingService extends Component
{
    private const LIMIT = 500;

    /** @var array<string, list<string>> */
    private const CITY_ALIASES = [
        'minneapolis' => ['mpls', 'minneapolis'],
        'mpls' => ['mpls', 'minneapolis'],
        'saint paul' => ['saint paul', 'st paul', 'st. paul'],
        'st paul' => ['saint paul', 'st paul', 'st. paul'],
        'st. paul' => ['saint paul', 'st paul', 'st. paul'],
    ];

    /**
     * @return list<array{
     *     location: Entry,
     *     provider: Entry,
     *     hasAvailability: bool,
     *     availabilityUpdatedAt: ?DateTimeInterface,
     *     isUnclaimedSoftLaunch: bool
     * }>
     */
    public function getDirectoryListings(string $searchTerm, bool $onlyAvailable): array
    {
        /** @var ProviderOnboardingService $onboarding */
        $onboarding = Craft::$app->getModule('portal')->get('providerOnboarding');
        $softLaunch = $onboarding->isSoftLaunch();
        $claimedProviderIds = $softLaunch ? array_fill_keys($onboarding->getClaimedProviderIds(), true) : [];

        $locationsQuery = Entry::find()
            ->section('locations')
            ->status(null)
            ->with(['provider', 'provider.logo'])
            ->limit(self::LIMIT);

        $searchTerm = trim($searchTerm);
        if ($searchTerm !== '') {
            $matchingIds = $this->matchingLocationIds($searchTerm);
            $locationsQuery->id($matchingIds !== [] ? $matchingIds : false);
        }

        if ($onlyAvailable) {
            $locationsQuery->availability(true);
        }

        $rows = [];
        foreach ($locationsQuery->all() as $location) {
            $provider = $location->provider->one();
            if (!$provider) {
                continue;
            }

            $isUnclaimedSoftLaunch = $softLaunch && !isset($claimedProviderIds[(int)$provider->id]);
            if ($onlyAvailable && $isUnclaimedSoftLaunch) {
                continue;
            }

            $stamp = $location->availabilityUpdatedAt ?? null;
            $rows[] = [
                'location' => $location,
                'provider' => $provider,
                'hasAvailability' => (bool)$location->getFieldValue('availability'),
                'availabilityUpdatedAt' => $stamp,
                'isUnclaimedSoftLaunch' => $isUnclaimedSoftLaunch,
            ];
        }

        usort(
            $rows,
            static function (array $a, array $b): int {
                $bStamp = $b['availabilityUpdatedAt'] ? $b['availabilityUpdatedAt']->getTimestamp() : 0;
                $aStamp = $a['availabilityUpdatedAt'] ? $a['availabilityUpdatedAt']->getTimestamp() : 0;

                return $bStamp <=> $aStamp;
            }
        );

        return $rows;
    }

    /**
     * @return int[]
     */
    private function matchingLocationIds(string $searchTerm): array
    {
        $matchingProviderIds = Entry::find()
            ->section('providers')
            ->status(null)
            ->search($searchTerm . '*')
            ->ids();

        $providerMatchLocationIds = $matchingProviderIds !== []
            ? Entry::find()
                ->section('locations')
                ->status(null)
                ->relatedTo(['field' => 'provider', 'targetElement' => $matchingProviderIds])
                ->ids()
            : [];

        $normalizedSearch = mb_strtolower($searchTerm);
        $citySearchTerms = self::CITY_ALIASES[$normalizedSearch] ?? [$searchTerm];
        $cityPatterns = [];
        foreach ($citySearchTerms as $term) {
            $cityPatterns[] = '*' . $term . '*';
            $cityLikeTerm = mb_convert_case(mb_strtolower($term), MB_CASE_TITLE, 'UTF-8');
            if ($cityLikeTerm !== $term) {
                $cityPatterns[] = '*' . $cityLikeTerm . '*';
            }
        }
        $cityPatterns = array_values(array_unique($cityPatterns));

        $cityMatchLocationIds = Entry::find()
            ->section('locations')
            ->status(null)
            ->city(array_merge(['or'], $cityPatterns))
            ->ids();

        return array_values(array_unique(array_merge(
            array_map('intval', $providerMatchLocationIds),
            array_map('intval', $cityMatchLocationIds)
        )));
    }
}
