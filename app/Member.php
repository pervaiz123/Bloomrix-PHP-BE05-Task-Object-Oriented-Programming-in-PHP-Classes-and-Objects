<?php

declare(strict_types=1);

class Member
{
    public const TYPE = 'Regular';

    // Protected property allows specialized member classes to customize it.
    protected static string $membershipPrefix = 'MEM';

    private string $id;
    private string $name;
    private string $email;
    private string $membershipNumber;

    public function __construct(
        string $id,
        string $name,
        string $email
    ) {
        $id = trim($id);

        if ($id === '') {
            throw new InvalidArgumentException('Member ID is required.');
        }

        $this->id = $id;
        $this->setName($name);
        $this->setEmail($email);

        $this->membershipNumber = static::generateMembershipNumber();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $name = trim($name);

        if ($name === '' || strlen($name) > 400) {
            throw new InvalidArgumentException(
                'Member name must contain between 1 and 100 characters.'
            );
        }

        $this->name = $name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $email = strtolower(trim($email));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException(
                'Please enter a valid email address.'
            );
        }

        $this->email = $email;
    }

    public function getMembershipNumber(): string
    {
        return $this->membershipNumber;
    }

    public function getMembershipType(): string
    {
        return self::TYPE;
    }

    /**
     * Generate a unique membership number using late static binding.
     */
    public static function generateMembershipNumber(): string
    {
        return static::$membershipPrefix
            . '-'
            . date('Ymd')
            . '-'
            . strtoupper(bin2hex(random_bytes(3)));
    }
}