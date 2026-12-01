<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/Book.php';
require_once __DIR__ . '/../app/Member.php';
require_once __DIR__ . '/../app/PremiumMember.php';
require_once __DIR__ . '/../app/Library.php';

// Configure and start the session before accessing session data.
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_name('BE05_LIBRARY_SESSION');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

/**
 * Escape values before displaying them in HTML.
 */
function e(mixed $value): string
{
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES | ENT_SUBSTITUTE,
        'UTF-8'
    );
}

/**
 * Read a string from an input array without accepting unexpected types.
 */
function inputString(array $source, string $key): string
{
    $value = $source[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

/**
 * Count characters safely, including multibyte text when available.
 */
function characterLength(string $value): int
{
    return function_exists('mb_strlen')
        ? mb_strlen($value, 'UTF-8')
        : strlen($value);
}

/**
 * Generate and retrieve the session CSRF token.
 */
function csrfToken(): string
{
    if (
        !isset($_SESSION['csrf_token'])
        || !is_string($_SESSION['csrf_token'])
    ) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

/**
 * Save a temporary message for the next page request.
 */
function setFlashMessage(string $type, string $message): void
{
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Redirect after a successful request or completed action.
 */
function redirectToIndex(): never
{
    header('Location: index.php', true, 303);
    exit;
}

// Restore the library object from the current session.
if (
    !isset($_SESSION['library'])
    || !($_SESSION['library'] instanceof Library)
) {
    $_SESSION['library'] = new Library();
}

$library = $_SESSION['library'];

$csrfToken = csrfToken();

$flashMessage = $_SESSION['flash_message'] ?? null;
unset($_SESSION['flash_message']);

$errors = [];

$oldInput = [
    'book_title' => '',
    'book_author' => '',
    'book_isbn' => '',
    'member_name' => '',
    'member_email' => '',
    'member_type' => 'regular',
];

$requestMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

// Allow only GET and POST requests.
if (!in_array($requestMethod, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit('Method not allowed.');
}

/**
 * Handle form submissions.
 */
if ($requestMethod === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? null;

    if (
        !is_string($submittedToken)
        || !hash_equals($csrfToken, $submittedToken)
    ) {
        setFlashMessage(
            'error',
            'Your session expired or the request was invalid. Please try again.'
        );

        redirectToIndex();
    }

    $action = strtolower(inputString($_POST, 'action'));

    switch ($action) {
        case 'add_book':

            // Collect and validate book details.
            $oldInput['book_title'] = inputString($_POST, 'book_title');
            $oldInput['book_author'] = inputString($_POST, 'book_author');
            $oldInput['book_isbn'] = inputString($_POST, 'book_isbn');

            $title = $oldInput['book_title'];
            $author = $oldInput['book_author'];

            $isbn = strtoupper(
                preg_replace(
                    '/[\s-]+/',
                    '',
                    $oldInput['book_isbn']
                ) ?? ''
            );

            if ($title === '') {
                $errors[] = 'Book title is required.';
            } elseif (characterLength($title) > 120) {
                $errors[] = 'Book title cannot exceed 120 characters.';
            }

            if ($author === '') {
                $errors[] = 'Author name is required.';
            } elseif (characterLength($author) > 100) {
                $errors[] = 'Author name cannot exceed 100 characters.';
            }

            if (!preg_match('/^(?:\d{9}[\dX]|\d{13})$/', $isbn)) {
                $errors[] = 'Enter a valid ISBN-10 or ISBN-13.';
            }

            if ($errors === []) {
                try {
                    $book = new Book(
                        'BOK-' . strtoupper(bin2hex(random_bytes(4))),
                        $title,
                        $author,
                        $isbn
                    );

                    $library->addBook($book);

                    setFlashMessage(
                        'success',
                        'Book added to the library successfully.'
                    );

                    redirectToIndex();
                } catch (InvalidArgumentException $exception) {
                    $errors[] = $exception->getMessage();
                } catch (Throwable $exception) {
                    error_log($exception->getMessage());

                    $errors[] = 'The book could not be added. Please try again.';
                }
            }

            break;

        case 'register_member':

            // Collect and validate member information.
            $oldInput['member_name'] = inputString($_POST, 'member_name');
            $oldInput['member_email'] = inputString($_POST, 'member_email');
            $oldInput['member_type'] = strtolower(
                inputString($_POST, 'member_type')
            );

            $name = $oldInput['member_name'];
            $email = strtolower($oldInput['member_email']);
            $memberType = $oldInput['member_type'];

            if ($name === '') {
                $errors[] = 'Member name is required.';
            } elseif (characterLength($name) > 100) {
                $errors[] = 'Member name cannot exceed 100 characters.';
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Enter a valid email address.';
            }

            if (!in_array($memberType, ['regular', 'premium'], true)) {
                $errors[] = 'Select a valid membership type.';
            }

            if ($errors === []) {
                try {
                    $memberId = 'MBR-' . strtoupper(bin2hex(random_bytes(4)));

                    // Instantiate the selected member type.
                    $member = $memberType === 'premium'
                        ? new PremiumMember($memberId, $name, $email)
                        : new Member($memberId, $name, $email);

                    $library->registerMember($member);

                    setFlashMessage(
                        'success',
                        'Member registered successfully.'
                    );

                    redirectToIndex();
                } catch (InvalidArgumentException $exception) {
                    $errors[] = $exception->getMessage();
                } catch (Throwable $exception) {
                    error_log($exception->getMessage());

                    $errors[] = 'The member could not be registered. Please try again.';
                }
            }

            break;

        case 'issue_book':

            $bookId = inputString($_POST, 'book_id');
            $memberId = inputString($_POST, 'member_id');

            if ($bookId === '' || $memberId === '') {
                setFlashMessage(
                    'error',
                    'Select both a book and a registered member.'
                );

                redirectToIndex();
            }

            if ($library->issueBook($bookId, $memberId)) {
                setFlashMessage(
                    'success',
                    'Book issued to the selected member successfully.'
                );
            } else {
                setFlashMessage(
                    'error',
                    'The book is unavailable or the selected member does not exist.'
                );
            }

            redirectToIndex();

        case 'return_book':

            $bookId = inputString($_POST, 'book_id');

            if ($bookId !== '' && $library->returnBook($bookId)) {
                setFlashMessage(
                    'success',
                    'Book returned to the library successfully.'
                );
            } else {
                setFlashMessage(
                    'error',
                    'The book could not be returned.'
                );
            }

            redirectToIndex();

        default:

            setFlashMessage(
                'error',
                'Invalid request. Please try again.'
            );

            redirectToIndex();
    }
}

// Search books by title, author, or ISBN.
$searchQuery = inputString($_GET, 'q');

$allBooks = $searchQuery === ''
    ? $library->displayAllBooks()
    : $library->searchBook($searchQuery);

// Separate books according to their availability.
$availableBooks = array_values(
    array_filter(
        $allBooks,
        static fn(Book $book): bool => $book->isAvailable()
    )
);

$issuedBooks = array_values(
    array_filter(
        $allBooks,
        static fn(Book $book): bool => !$book->isAvailable()
    )
);

$members = $library->getMembers();

$totalBooks = $library->getTotalBooks();
$totalAvailable = count($library->getAvailableBooks());
$totalIssued = count($library->getIssuedBooks());
$totalMembers = $library->getTotalMembers();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        name="description"
        content="Manage library books, members, and book lending."
    >

    <title>Library Desk | Library Management</title>

    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

    <header class="topbar">

        <div class="topbar-inner">

            <a href="index.php" class="brand">

                <span class="brand-mark">L</span>

                <span class="brand-text">
                    <strong>Library Desk</strong>
                    <small>Library Management</small>
                </span>

            </a>

            <div class="school-name">
                Shaheed Rajib Anmol Free Education System
            </div>

        </div>

    </header>

    <main class="container">

        <section class="welcome-section">

            <div>
                <p class="eyebrow">LIBRARY MANAGEMENT</p>

                <h1>Welcome to your library.</h1>

                <p class="welcome-text">
                    Manage your book collection and registered members
                    in one place.
                </p>
            </div>

            <div class="date-display">
                <span>Today</span>
                <strong><?= e(date('l, F j, Y')) ?></strong>
            </div>

        </section>

        <?php if (is_array($flashMessage)): ?>

                <div class="alert alert-<?= e($flashMessage['type'] ?? 'info') ?>">
                    <?= e($flashMessage['message'] ?? '') ?>
                </div>

        <?php endif; ?>

        <?php if ($errors !== []): ?>

                <div class="alert alert-error">

                    <strong>Please correct the following:</strong>

                    <ul>
                        <?php foreach ($errors as $error): ?>
                                <li><?= e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>

                </div>

        <?php endif; ?>

        <!-- Library summary. -->
        <section class="summary-grid">

            <article class="summary-card">
                <span class="summary-label">Total Books</span>
                <strong><?= e($totalBooks) ?></strong>
                <span class="summary-caption">Registered books</span>
            </article>

            <article class="summary-card">
                <span class="summary-label">Available Books</span>
                <strong class="success-text"><?= e($totalAvailable) ?></strong>
                <span class="summary-caption">Ready to be issued</span>
            </article>

            <article class="summary-card">
                <span class="summary-label">Issued Books</span>
                <strong class="warning-text"><?= e($totalIssued) ?></strong>
                <span class="summary-caption">Currently with members</span>
            </article>

            <article class="summary-card">
                <span class="summary-label">Members</span>
                <strong><?= e($totalMembers) ?></strong>
                <span class="summary-caption">Registered members</span>
            </article>

        </section>

        <!-- Book and member registration forms. -->
        <section class="forms-grid">

            <article class="panel">

                <div class="panel-heading">
                    <div>
                        <p class="eyebrow">BOOK COLLECTION</p>
                        <h2>Add a book</h2>
                    </div>

                    <span class="heading-icon">+</span>
                </div>

                <form method="POST" action="index.php" class="form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="add_book"
                    >

                    <div class="form-group">
                        <label for="book_title">Book title</label>

                        <input
                            type="text"
                            id="book_title"
                            name="book_title"
                            maxlength="120"
                            placeholder="Enter book title"
                            value="<?= e($oldInput['book_title']) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="book_author">Author</label>

                        <input
                            type="text"
                            id="book_author"
                            name="book_author"
                            maxlength="100"
                            placeholder="Enter author name"
                            value="<?= e($oldInput['book_author']) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="book_isbn">ISBN</label>

                        <input
                            type="text"
                            id="book_isbn"
                            name="book_isbn"
                            placeholder="ISBN-10 or ISBN-13"
                            value="<?= e($oldInput['book_isbn']) ?>"
                            required
                        >
                    </div>

                    <button type="submit" class="button button-primary button-full">
                        Add Book
                    </button>

                </form>

            </article>

            <article class="panel">

                <div class="panel-heading">
                    <div>
                        <p class="eyebrow">MEMBERSHIP</p>
                        <h2>Register a member</h2>
                    </div>

                    <span class="heading-icon">+</span>
                </div>

                <form method="POST" action="index.php" class="form">

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= e($csrfToken) ?>"
                    >

                    <input
                        type="hidden"
                        name="action"
                        value="register_member"
                    >

                    <div class="form-group">
                        <label for="member_name">Full name</label>

                        <input
                            type="text"
                            id="member_name"
                            name="member_name"
                            maxlength="100"
                            placeholder="Enter member name"
                            value="<?= e($oldInput['member_name']) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="member_email">Email address</label>

                        <input
                            type="email"
                            id="member_email"
                            name="member_email"
                            placeholder="member@example.com"
                            value="<?= e($oldInput['member_email']) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="member_type">Membership type</label>

                        <select
                            id="member_type"
                            name="member_type"
                            required
                        >
                            <option
                                value="regular"
                                <?= $oldInput['member_type'] === 'regular'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Regular Member
                            </option>

                            <option
                                value="premium"
                                <?= $oldInput['member_type'] === 'premium'
                                    ? 'selected'
                                    : '' ?>
                            >
                                Premium Member
                            </option>
                        </select>
                    </div>

                    <button type="submit" class="button button-primary button-full">
                        Register Member
                    </button>

                </form>

            </article>

        </section>

        <!-- Book issuing form. -->
        <section class="panel issue-panel">

            <div class="panel-heading">
                <div>
                    <p class="eyebrow">BOOK LENDING</p>
                    <h2>Issue a book</h2>
                </div>
            </div>

            <?php if ($availableBooks !== [] && $members !== []): ?>

                    <form method="POST" action="index.php" class="issue-form">

                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= e($csrfToken) ?>"
                        >

                        <input
                            type="hidden"
                            name="action"
                            value="issue_book"
                        >

                        <div class="form-group">
                            <label for="issue_book_id">Select available book</label>

                            <select
                                id="issue_book_id"
                                name="book_id"
                                required
                            >
                                <option value="">Choose a book</option>

                                <?php foreach ($library->getAvailableBooks() as $book): ?>

                                        <option value="<?= e($book->getId()) ?>">
                                            <?= e($book->getTitle()) ?>
                                            — <?= e($book->getAuthor()) ?>
                                        </option>

                                <?php endforeach; ?>

                            </select>
                        </div>

                        <div class="form-group">
                            <label for="issue_member_id">Select member</label>

                            <select
                                id="issue_member_id"
                                name="member_id"
                                required
                            >
                                <option value="">Choose a member</option>

                                <?php foreach ($members as $member): ?>

                                        <option value="<?= e($member->getId()) ?>">
                                            <?= e($member->getName()) ?>
                                            (<?= e($member->getMembershipNumber()) ?>)
                                        </option>

                                <?php endforeach; ?>

                            </select>
                        </div>

                        <button type="submit" class="button button-primary issue-button">
                            Issue Book
                        </button>

                    </form>

            <?php elseif ($availableBooks === []): ?>

                    <p class="empty-message">
                        No available books to issue. Add a book or return an issued book.
                    </p>

            <?php else: ?>

                    <p class="empty-message">
                        Register a member before issuing books.
                    </p>

            <?php endif; ?>

        </section>

        <!-- Book search. -->
        <section class="search-section">

            <div>
                <p class="eyebrow">COLLECTION</p>
                <h2>Book catalogue</h2>
            </div>

            <form method="GET" action="index.php" class="search-form">

                <input
                    type="search"
                    name="q"
                    value="<?= e($searchQuery) ?>"
                    placeholder="Search title, author, or ISBN"
                    aria-label="Search books"
                >

                <button type="submit" class="button button-primary">
                    Search
                </button>

                <?php if ($searchQuery !== ''): ?>
                        <a href="index.php" class="clear-search">Clear</a>
                <?php endif; ?>

            </form>

        </section>

        <!-- Available books. -->
        <section class="panel list-panel">

            <div class="panel-heading">

                <div>
                    <p class="eyebrow">READY TO BORROW</p>
                    <h2>Available books</h2>
                </div>

                <span class="count-badge"><?= e(count($availableBooks)) ?></span>

            </div>

            <?php if ($availableBooks === []): ?>

                    <div class="empty-state">
                        <h3>No available books</h3>
                        <p>
                            <?= $searchQuery !== ''
                                ? 'No available books match your search.'
                                : 'Books added to the library will appear here.' ?>
                        </p>
                    </div>

            <?php else: ?>

                    <div class="table-wrapper">

                        <table>

                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Author</th>
                                    <th>ISBN</th>
                                    <th>Status</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($availableBooks as $book): ?>

                                        <tr>
                                            <td>
                                                <strong><?= e($book->getTitle()) ?></strong>
                                            </td>

                                            <td><?= e($book->getAuthor()) ?></td>

                                            <td class="isbn-cell">
                                                <?= e($book->getIsbn()) ?>
                                            </td>

                                            <td>
                                                <span class="status-badge status-available">
                                                    <?= e($book->getAvailabilityStatus()) ?>
                                                </span>
                                            </td>
                                        </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

            <?php endif; ?>

        </section>

        <!-- Issued books and return actions. -->
        <section class="panel list-panel">

            <div class="panel-heading">

                <div>
                    <p class="eyebrow">CURRENTLY BORROWED</p>
                    <h2>Issued books</h2>
                </div>

                <span class="count-badge"><?= e(count($issuedBooks)) ?></span>

            </div>

            <?php if ($issuedBooks === []): ?>

                    <div class="empty-state">
                        <h3>No issued books</h3>
                        <p>Books issued to members will appear here.</p>
                    </div>

            <?php else: ?>

                    <div class="table-wrapper">

                        <table>

                            <thead>
                                <tr>
                                    <th>Book</th>
                                    <th>Author</th>
                                    <th>Issued to</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($issuedBooks as $book): ?>

                                        <?php
                                        $issuedMember = $library->findMemberById(
                                            $book->getIssuedToMemberId() ?? ''
                                        );
                                        ?>

                                        <tr>
                                            <td>
                                                <strong><?= e($book->getTitle()) ?></strong>
                                            </td>

                                            <td><?= e($book->getAuthor()) ?></td>

                                            <td>
                                                <?= e(
                                                    $issuedMember !== null
                                                    ? $issuedMember->getName()
                                                    : 'Unknown member'
                                                ) ?>
                                            </td>

                                            <td>
                                                <span class="status-badge status-issued">
                                                    <?= e($book->getAvailabilityStatus()) ?>
                                                </span>
                                            </td>

                                            <td>

                                                <form method="POST" action="index.php">

                                                    <input
                                                        type="hidden"
                                                        name="csrf_token"
                                                        value="<?= e($csrfToken) ?>"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="action"
                                                        value="return_book"
                                                    >

                                                    <input
                                                        type="hidden"
                                                        name="book_id"
                                                        value="<?= e($book->getId()) ?>"
                                                    >

                                                    <button
                                                        type="submit"
                                                        class="button button-return"
                                                    >
                                                        Return Book
                                                    </button>

                                                </form>

                                            </td>
                                        </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

            <?php endif; ?>

        </section>

        <!-- Registered members. -->
        <section class="panel list-panel">

            <div class="panel-heading">

                <div>
                    <p class="eyebrow">MEMBERSHIP DIRECTORY</p>
                    <h2>Registered members</h2>
                </div>

                <span class="count-badge"><?= e(count($members)) ?></span>

            </div>

            <?php if ($members === []): ?>

                    <div class="empty-state">
                        <h3>No registered members</h3>
                        <p>New members will appear here after registration.</p>
                    </div>

            <?php else: ?>

                    <div class="table-wrapper">

                        <table>

                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Membership number</th>
                                    <th>Type</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php foreach ($members as $member): ?>

                                        <tr>
                                            <td>
                                                <strong><?= e($member->getName()) ?></strong>
                                            </td>

                                            <td><?= e($member->getEmail()) ?></td>

                                            <td class="isbn-cell">
                                                <?= e($member->getMembershipNumber()) ?>
                                            </td>

                                            <td>
                                                <span class="member-badge <?= $member instanceof PremiumMember
                                                    ? 'premium-badge'
                                                    : 'regular-badge' ?>">
                                                    <?= e($member->getMembershipType()) ?>
                                                </span>
                                            </td>
                                        </tr>

                                <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

            <?php endif; ?>

        </section>

    </main>

    <footer class="footer">
        <p>
            Shaheed Rajib Anmol Free Education System
            <span>·</span>
            Library Desk
        </p>
    </footer>

</body>

</html>