<?php

declare(strict_types=1);

require_once __DIR__ . '/Book.php';
require_once __DIR__ . '/Member.php';
require_once __DIR__ . '/PremiumMember.php';

class Library
{
    private array $books = [];
    private array $members = [];

    public function __construct()
    {
        $this->books = [];
        $this->members = [];
    }

    /**
     * Register a new book in the library.
     */
    public function addBook(Book $book): void
    {
        foreach ($this->books as $existingBook) {
            if ($existingBook->getId() === $book->getId()) {
                throw new InvalidArgumentException(
                    'A book with this ID already exists.'
                );
            }

            if ($existingBook->getIsbn() === $book->getIsbn()) {
                throw new InvalidArgumentException(
                    'A book with this ISBN is already registered.'
                );
            }
        }

        $this->books[] = $book;
    }

    /**
     * Return every registered book.
     */
    public function displayAllBooks(): array
    {
        return $this->books;
    }

    /**
     * Return all books currently available.
     */
    public function getAvailableBooks(): array
    {
        return array_values(
            array_filter(
                $this->books,
                static fn(Book $book): bool => $book->isAvailable()
            )
        );
    }

    /**
     * Return all books currently issued to members.
     */
    public function getIssuedBooks(): array
    {
        return array_values(
            array_filter(
                $this->books,
                static fn(Book $book): bool => !$book->isAvailable()
            )
        );
    }

    /**
     * Find a book by its unique ID.
     */
    public function findBookById(string $id): ?Book
    {
        foreach ($this->books as $book) {
            if ($book->getId() === $id) {
                return $book;
            }
        }

        return null;
    }

    /**
     * Search books by title, author, or ISBN.
     */
    public function searchBook(string $query): array
    {
        $query = trim($query);

        if ($query === '') {
            return $this->displayAllBooks();
        }

        $searchTerm = function_exists('mb_strtolower')
            ? mb_strtolower($query, 'UTF-8')
            : strtolower($query);

        return array_values(
            array_filter(
                $this->books,
                static function (Book $book) use ($searchTerm): bool {
                    $searchableFields = [
                        $book->getTitle(),
                        $book->getAuthor(),
                        $book->getIsbn(),
                    ];

                    foreach ($searchableFields as $field) {
                        $normalizedField = function_exists('mb_strtolower')
                            ? mb_strtolower($field, 'UTF-8')
                            : strtolower($field);

                        if (str_contains($normalizedField, $searchTerm)) {
                            return true;
                        }
                    }

                    return false;
                }
            )
        );
    }

    /**
     * Register a regular or premium member.
     */
    public function registerMember(Member $member): void
    {
        foreach ($this->members as $existingMember) {
            if ($existingMember->getId() === $member->getId()) {
                throw new InvalidArgumentException(
                    'A member with this ID already exists.'
                );
            }

            if (
                strtolower($existingMember->getEmail())
                === strtolower($member->getEmail())
            ) {
                throw new InvalidArgumentException(
                    'This email address is already registered.'
                );
            }

            if (
                $existingMember->getMembershipNumber()
                === $member->getMembershipNumber()
            ) {
                throw new InvalidArgumentException(
                    'This membership number is already in use.'
                );
            }
        }

        $this->members[] = $member;
    }

    /**
     * Return all registered members.
     */
    public function getMembers(): array
    {
        return $this->members;
    }

    /**
     * Find a registered member by ID.
     */
    public function findMemberById(string $id): ?Member
    {
        foreach ($this->members as $member) {
            if ($member->getId() === $id) {
                return $member;
            }
        }

        return null;
    }

    /**
     * Issue an available book to a registered member.
     */
    public function issueBook(string $bookId, string $memberId): bool
    {
        $book = $this->findBookById($bookId);
        $member = $this->findMemberById($memberId);

        if ($book === null || $member === null) {
            return false;
        }

        return $book->issueTo($member);
    }

    /**
     * Return an issued book to the library.
     */
    public function returnBook(string $bookId): bool
    {
        $book = $this->findBookById($bookId);

        if ($book === null) {
            return false;
        }

        return $book->returnToLibrary();
    }

    public function getTotalBooks(): int
    {
        return count($this->books);
    }

    public function getTotalMembers(): int
    {
        return count($this->members);
    }
}