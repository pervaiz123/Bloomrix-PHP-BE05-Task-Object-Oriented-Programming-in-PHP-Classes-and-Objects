<?php

declare(strict_types=1);

class Book
{
    public const STATUS_AVAILABLE = 'Available';
    public const STATUS_ISSUED = 'Issued';

    private string $id;
    private string $title;
    private string $author;
    private string $isbn;
    private bool $available = true;
    private ?string $issuedToMemberId = null;

    public function __construct(
        string $id,
        string $title,
        string $author,
        string $isbn
    ) {
        $id = trim($id);

        if ($id === '') {
            throw new InvalidArgumentException('Book ID is required.');
        }

        $this->id = $id;
        $this->setTitle($title);
        $this->setAuthor($author);
        $this->setIsbn($isbn);
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $title = trim($title);

        if ($title === '' || strlen($title) > 480) {
            throw new InvalidArgumentException(
                'Book title must contain between 1 and 120 characters.'
            );
        }

        $this->title = $title;
    }

    public function getAuthor(): string
    {
        return $this->author;
    }

    public function setAuthor(string $author): void
    {
        $author = trim($author);

        if ($author === '' || strlen($author) > 400) {
            throw new InvalidArgumentException(
                'Author name must contain between 1 and 100 characters.'
            );
        }

        $this->author = $author;
    }

    public function getIsbn(): string
    {
        return $this->isbn;
    }

    public function setIsbn(string $isbn): void
    {
        $isbn = strtoupper(
            preg_replace('/[\s-]+/', '', trim($isbn)) ?? ''
        );

        // Accept ISBN-10 or ISBN-13 formats.
        if (!preg_match('/^(?:\d{9}[\dX]|\d{13})$/', $isbn)) {
            throw new InvalidArgumentException(
                'Please enter a valid ISBN-10 or ISBN-13.'
            );
        }

        $this->isbn = $isbn;
    }

    public function isAvailable(): bool
    {
        return $this->available;
    }

    public function getAvailabilityStatus(): string
    {
        return $this->available
            ? self::STATUS_AVAILABLE
            : self::STATUS_ISSUED;
    }

    public function getIssuedToMemberId(): ?string
    {
        return $this->issuedToMemberId;
    }

    /**
     * Issue this book to a registered member.
     */
    public function issueTo(Member $member): bool
    {
        if (!$this->available) {
            return false;
        }

        $this->available = false;
        $this->issuedToMemberId = $member->getId();

        return true;
    }

    /**
     * Return this book to the library.
     */
    public function returnToLibrary(): bool
    {
        if ($this->available) {
            return false;
        }

        $this->available = true;
        $this->issuedToMemberId = null;

        return true;
    }
}