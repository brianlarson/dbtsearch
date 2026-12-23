<?php
/**
 * Verify directory listing selection against Craft.
 *
 * Usage: ddev exec php scripts/test-directory-listing.php
 */

require __DIR__ . '/../bootstrap.php';
/** @var craft\console\Application $app */
$app = require CRAFT_VENDOR_PATH . '/craftcms/cms/bootstrap/console.php';
$app->init();

use craft\elements\Entry;
use modules\portal\Module;
use modules\portal\services\DirectoryListingService;

$failures = [];

$module = Craft::$app->getModule('portal');
if (!$module instanceof Module) {
    fwrite(STDERR, "portal module missing\n");
    exit(1);
}

$listing = $module->get('directoryListing');
if (!$listing instanceof DirectoryListingService) {
    fwrite(STDERR, "directoryListing component missing\n");
    exit(1);
}

$onboarding = $module->get('providerOnboarding');
$softLaunch = $onboarding->isSoftLaunch();

$rowsAll = $listing->getDirectoryListings('', false);
$rowsAvailable = $listing->getDirectoryListings('', true);

if (count($rowsAll) === 0) {
    $failures[] = 'Expected directory listings when availability filter is off.';
}

if (count($rowsAll) > 500) {
    $failures[] = 'Directory listings exceeded the 500 cap.';
}

$requiredKeys = ['location', 'provider', 'hasAvailability', 'availabilityUpdatedAt', 'isUnclaimedSoftLaunch'];
foreach ($rowsAll as $i => $row) {
    foreach ($requiredKeys as $key) {
        if (!array_key_exists($key, $row)) {
            $failures[] = "Row {$i} missing {$key}.";
        }
    }
    if (!($row['location'] instanceof Entry) || !($row['provider'] instanceof Entry)) {
        $failures[] = "Row {$i} location/provider are not entries.";
        continue;
    }
    $linked = $row['location']->provider->one();
    if (!$linked || (int)$linked->id !== (int)$row['provider']->id) {
        $failures[] = "Row {$i} provider does not match location.provider.";
    }
    $hasAvail = (bool)$row['location']->getFieldValue('availability');
    if ($row['hasAvailability'] !== $hasAvail) {
        $failures[] = "Row {$i} hasAvailability does not match the location field.";
    }
}

$prevStamp = PHP_INT_MAX;
foreach ($rowsAvailable as $i => $row) {
    if (!$row['hasAvailability']) {
        $failures[] = "Available-only row {$i} is not available.";
    }
    if ($softLaunch && $row['isUnclaimedSoftLaunch']) {
        $failures[] = "Available-only row {$i} is unclaimed during soft launch.";
    }
    $stamp = $row['availabilityUpdatedAt'] ? $row['availabilityUpdatedAt']->getTimestamp() : 0;
    if ($stamp > $prevStamp) {
        $failures[] = "Available-only sort is not descending by availabilityUpdatedAt at row {$i}.";
    }
    $prevStamp = $stamp;
}

$minneapolisLocations = Entry::find()
    ->section('locations')
    ->status(null)
    ->city('*Minneapolis*')
    ->with(['provider'])
    ->all();

$minneapolisWithProvider = [];
foreach ($minneapolisLocations as $location) {
    if ($location->provider->one()) {
        $minneapolisWithProvider[(int)$location->id] = $location;
    }
}

$mplsRows = $listing->getDirectoryListings('mpls', false);
$mplsIds = [];
foreach ($mplsRows as $row) {
    $mplsIds[(int)$row['location']->id] = true;
}

foreach ($minneapolisWithProvider as $id => $location) {
    if (!isset($mplsIds[$id])) {
        $failures[] = "Search mpls missed Minneapolis location {$id} {$location->title}.";
    }
}

if ($failures !== []) {
    echo "FAIL\n";
    foreach ($failures as $failure) {
        echo "  - {$failure}\n";
    }
    exit(1);
}

echo 'PASS: ' . count($rowsAll) . ' listings; available-only ' . count($rowsAvailable)
    . '; mpls includes ' . count($minneapolisWithProvider) . " Minneapolis locations.\n";
