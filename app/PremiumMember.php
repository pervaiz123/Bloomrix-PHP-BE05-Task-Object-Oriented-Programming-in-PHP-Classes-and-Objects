<?php

declare(strict_types=1);

require_once __DIR__ . '/Member.php';

class PremiumMember extends Member
{
    public const TYPE = 'Premium';

    protected static string $membershipPrefix = 'PRE';

    /**
     * Override the membership type inherited from Member.
     */
    public function getMembershipType(): string
    {
        return self::TYPE;
    }
}