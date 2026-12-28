<?php

namespace App\Support;

use App\Models\BrandingSettings;

/**
 * The organization that runs this install, as an Admin named it on the Branding tab.
 */
final class Organization
{
    /**
     * The saved organization name, or null when none is set.
     */
    public static function name(): ?string
    {
        return BrandingSettings::current()?->organization_name;
    }
}
