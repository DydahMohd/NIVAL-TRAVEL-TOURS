<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
nival_start_session();

function admin_escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect_to_dashboard(): void
{
    header('Location: admin.php#inquiries', true, 303);
    exit;
}

$csrfToken = nival_csrf_token();
$loginError = '';
$dashboardError = '';
$inquiries = [];
$statusCounts = [
    'new' => 0,
    'contacted' => 0,
    'confirmed' => 0,
    'cancelled' => 0,
];
$isAdmin = ($_SESSION['nival_admin_authenticated'] ?? false) === true;
$adminLoginConfigured = false;

if (!$isAdmin) {
    try {
        nival_config('admin_password_hash');
        $adminLoginConfigured = true;
    } catch (RuntimeException $error) {
        $adminLoginConfigured = false;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!nival_csrf_is_valid($_POST['_csrf'] ?? null)) {
        http_response_code(403);
        if ($isAdmin) {
            $dashboardError = 'Your session expired. Reload the page and try again.';
        } else {
            $loginError = 'Your session expired. Reload the page and try again.';
        }
    } else {
        $action = isset($_POST['action']) && is_string($_POST['action'])
            ? $_POST['action']
            : '';

        if ($action === 'login' && !$isAdmin) {
            $lockedUntil = (int) ($_SESSION['nival_admin_locked_until'] ?? 0);
            if ($lockedUntil > time()) {
                http_response_code(429);
                $loginError = 'Too many unsuccessful attempts. Wait a few minutes and try again.';
            } else {
                try {
                    $passwordHash = nival_config('admin_password_hash');
                    $password = isset($_POST['password']) && is_string($_POST['password'])
                        ? $_POST['password']
                        : '';

                    if (password_verify($password, $passwordHash)) {
                        unset($_SESSION['nival_admin_login_failures']);
                        unset($_SESSION['nival_admin_locked_until']);
                        session_regenerate_id(true);
                        $_SESSION['nival_admin_authenticated'] = true;
                        redirect_to_dashboard();
                    }

                    $failures = (int) ($_SESSION['nival_admin_login_failures'] ?? 0) + 1;
                    $_SESSION['nival_admin_login_failures'] = $failures;
                    if ($failures >= 5) {
                        $_SESSION['nival_admin_locked_until'] = time() + 300;
                        unset($_SESSION['nival_admin_login_failures']);
                        http_response_code(429);
                        $loginError = 'Too many unsuccessful attempts. Wait a few minutes and try again.';
                    } else {
                        http_response_code(401);
                        $loginError = 'The password was not accepted.';
                    }
                } catch (RuntimeException $error) {
                    error_log('Nival admin configuration error: ' . $error->getMessage());
                    http_response_code(503);
                    $loginError = 'Admin login is not configured yet. Follow the setup instructions.';
                }
            }
        } elseif ($action === 'logout' && $isAdmin) {
            unset($_SESSION['nival_admin_authenticated']);
            unset($_SESSION['nival_csrf_token']);
            session_regenerate_id(true);
            header('Location: admin.php', true, 303);
            exit;
        } elseif ($action === 'update_status' && $isAdmin) {
            $idValue = isset($_POST['id']) && is_string($_POST['id'])
                ? $_POST['id']
                : '';
            $id = filter_var(
                $idValue,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1]]
            );
            $status = isset($_POST['status']) && is_string($_POST['status'])
                ? $_POST['status']
                : '';
            $allowedStatuses = ['new', 'contacted', 'confirmed', 'cancelled'];

            if ($id === false || !in_array($status, $allowedStatuses, true)) {
                http_response_code(422);
                $dashboardError = 'The requested status update is invalid.';
            } else {
                try {
                    $statement = nival_database()->prepare(
                        'UPDATE booking_inquiries SET status = :status WHERE id = :id'
                    );
                    $statement->execute(['status' => $status, 'id' => $id]);
                    $_SESSION['nival_admin_flash'] = 'Booking status updated.';
                    redirect_to_dashboard();
                } catch (PDOException $error) {
                    error_log('Nival admin status update error: ' . $error->getMessage());
                    http_response_code(503);
                    $dashboardError = 'The status could not be updated. Check the database connection.';
                } catch (RuntimeException $error) {
                    error_log('Nival admin configuration error: ' . $error->getMessage());
                    http_response_code(503);
                    $dashboardError = 'The database is not configured yet.';
                }
            }
        }
    }
}

$isAdmin = ($_SESSION['nival_admin_authenticated'] ?? false) === true;
$flashMessage = isset($_SESSION['nival_admin_flash']) && is_string($_SESSION['nival_admin_flash'])
    ? $_SESSION['nival_admin_flash']
    : '';
unset($_SESSION['nival_admin_flash']);

if ($isAdmin) {
    try {
        $statusStatement = nival_database()->query(
            'SELECT status, COUNT(*) AS total
             FROM booking_inquiries
             GROUP BY status'
        );
        foreach ($statusStatement->fetchAll() as $statusCount) {
            if (array_key_exists($statusCount['status'], $statusCounts)) {
                $statusCounts[$statusCount['status']] = (int) $statusCount['total'];
            }
        }

        $statement = nival_database()->query(
            'SELECT id, reference_code, customer_name, email, destination, traveller_count,
                    start_date, end_date, message, status, created_at
             FROM booking_inquiries
             ORDER BY created_at DESC
             LIMIT 200'
        );
        $inquiries = $statement->fetchAll();
    } catch (PDOException $error) {
        error_log('Nival admin database error: ' . $error->getMessage());
        http_response_code(503);
        $dashboardError = 'The database is unavailable. Check your database configuration and import database.sql.';
    } catch (RuntimeException $error) {
        error_log('Nival admin configuration error: ' . $error->getMessage());
        http_response_code(503);
        $dashboardError = 'The database is not configured yet. Follow the setup instructions.';
    }
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="robots" content="noindex, nofollow" />
    <meta name="theme-color" content="#09233d" />
    <title>Booking Admin | Nival Travel &amp; Tours</title>
    <link rel="stylesheet" href="styles.css?v=3" />
  </head>
  <body class="admin-body">
    <header class="admin-header">
      <div class="wrap admin-header-inner">
        <a class="brand" href="index.html" aria-label="Nival Travel and Tours home"><img src="nival-logo.png" alt="Nival Travel and Tours" /></a>
        <span>Booking administration</span>
        <?php if ($isAdmin): ?>
          <form method="post" action="admin.php">
            <input type="hidden" name="_csrf" value="<?= admin_escape($csrfToken) ?>" />
            <input type="hidden" name="action" value="logout" />
            <button class="button button-outline" type="submit">Sign out</button>
          </form>
        <?php endif; ?>
      </div>
    </header>

    <a class="skip-link" href="#admin-main">Skip to content</a>
    <main class="wrap admin-main" id="admin-main">
      <?php if (!$isAdmin): ?>
        <section class="admin-auth">
          <p class="eyebrow">Nival team</p>
          <h1>Booking enquiries</h1>
          <p>Sign in to review customer requests.</p>
          <?php if ($loginError !== ''): ?>
            <p class="admin-message admin-message--error" role="alert"><?= admin_escape($loginError) ?></p>
          <?php elseif (!$adminLoginConfigured): ?>
            <p class="admin-message admin-message--setup" role="status"><strong>Admin setup required.</strong> Run <code>setup-admin.ps1</code> from PowerShell using the steps in <a href="README.txt">README.txt</a>, then reload this page. The password prompt is private to this computer; do not send your password in chat.</p>
          <?php endif; ?>
          <form method="post" action="admin.php" class="admin-login-form">
            <input type="hidden" name="_csrf" value="<?= admin_escape($csrfToken) ?>" />
            <input type="hidden" name="action" value="login" />
            <label for="admin-password">Admin password</label>
            <input id="admin-password" type="password" name="password" autocomplete="current-password" required <?= $adminLoginConfigured ? '' : 'disabled' ?> />
            <button class="button" type="submit" <?= $adminLoginConfigured ? '' : 'disabled' ?>>Sign in</button>
          </form>
        </section>
      <?php else: ?>
        <section id="inquiries">
          <p class="eyebrow">Private admin area</p>
          <h1>Booking enquiries</h1>
          <p class="admin-intro">Review incoming requests and update their status. Customer information is private; only share it with staff who need it.</p>
          <?php if ($flashMessage !== ''): ?>
            <p class="admin-message admin-message--success" role="status"><?= admin_escape($flashMessage) ?></p>
          <?php endif; ?>
          <?php if ($dashboardError !== ''): ?>
            <p class="admin-message admin-message--error" role="alert"><?= admin_escape($dashboardError) ?></p>
          <?php else: ?>
            <div class="admin-stats" aria-label="Booking enquiry totals by status">
              <?php foreach (['new' => 'New', 'contacted' => 'Contacted', 'confirmed' => 'Confirmed', 'cancelled' => 'Cancelled'] as $status => $label): ?>
                <article class="admin-stat">
                  <span><?= admin_escape($label) ?></span>
                  <strong><?= admin_escape($statusCounts[$status]) ?></strong>
                </article>
              <?php endforeach; ?>
            </div>
            <div class="admin-filters">
              <div>
                <label for="admin-search">Search recent enquiries</label>
                <input id="admin-search" type="search" placeholder="Reference, name, email or destination" autocomplete="off" />
              </div>
              <div>
                <label for="admin-status-filter">Filter by status</label>
                <select id="admin-status-filter">
                  <option value="">All statuses</option>
                  <?php foreach (['new', 'contacted', 'confirmed', 'cancelled'] as $status): ?>
                    <option value="<?= admin_escape($status) ?>"><?= admin_escape(ucfirst($status)) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <button class="admin-filter-reset" id="admin-filter-reset" type="button">Clear filters</button>
            </div>
            <p class="admin-results" id="admin-results-count" role="status" aria-live="polite"></p>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <caption class="visually-hidden">Recent Nival booking enquiries</caption>
                <thead>
                  <tr>
                    <th scope="col">Request</th><th scope="col">Traveller</th><th scope="col">Trip</th><th scope="col">Message</th><th scope="col">Status</th>
                  </tr>
                </thead>
                <tbody>
                  <?php if ($inquiries === []): ?>
                    <tr><td colspan="5">No booking enquiries have been received yet.</td></tr>
                  <?php else: ?>
                    <?php foreach ($inquiries as $inquiry): ?>
                      <tr
                        data-inquiry-row
                        data-status="<?= admin_escape($inquiry['status']) ?>"
                        data-search="<?= admin_escape(implode(' ', [
                            $inquiry['reference_code'],
                            $inquiry['customer_name'],
                            $inquiry['email'],
                            $inquiry['destination'],
                            $inquiry['message'] ?? '',
                        ])) ?>"
                      >
                        <td>
                          <strong><?= admin_escape($inquiry['reference_code']) ?></strong>
                          <span class="admin-muted"><?= admin_escape($inquiry['created_at']) ?></span>
                        </td>
                        <td>
                          <?= admin_escape($inquiry['customer_name']) ?>
                          <a href="mailto:<?= admin_escape($inquiry['email']) ?>"><?= admin_escape($inquiry['email']) ?></a>
                          <span class="admin-muted"><?= (int) $inquiry['traveller_count'] > 0
                              ? admin_escape($inquiry['traveller_count']) . ' traveller(s)'
                              : 'Group size not specified' ?></span>
                        </td>
                        <td>
                          <?= admin_escape($inquiry['destination']) ?>
                          <span class="admin-muted">
                            <?= admin_escape($inquiry['start_date'] ?? 'Flexible') ?>
                            <?php if (!empty($inquiry['end_date'])): ?> – <?= admin_escape($inquiry['end_date']) ?><?php endif; ?>
                          </span>
                        </td>
                        <td class="admin-message-cell"><?= nl2br(admin_escape($inquiry['message'] ?? '')) ?></td>
                        <td>
                          <form method="post" action="admin.php" class="admin-status-form">
                            <input type="hidden" name="_csrf" value="<?= admin_escape($csrfToken) ?>" />
                            <input type="hidden" name="action" value="update_status" />
                            <input type="hidden" name="id" value="<?= admin_escape($inquiry['id']) ?>" />
                            <label class="visually-hidden" for="status-<?= admin_escape($inquiry['id']) ?>">Status for <?= admin_escape($inquiry['reference_code']) ?></label>
                            <select id="status-<?= admin_escape($inquiry['id']) ?>" name="status">
                              <?php foreach (['new', 'contacted', 'confirmed', 'cancelled'] as $status): ?>
                                <option value="<?= admin_escape($status) ?>" <?= $inquiry['status'] === $status ? 'selected' : '' ?>><?= admin_escape(ucfirst($status)) ?></option>
                              <?php endforeach; ?>
                            </select>
                            <button type="submit">Update</button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                    <tr class="admin-no-results" id="admin-no-results" hidden>
                      <td colspan="5">No enquiries match these filters.</td>
                    </tr>
                  <?php endif; ?>
                </tbody>
              </table>
            </div>
            <noscript><p class="admin-message">Search and status filters require JavaScript. All recent enquiries are still shown.</p></noscript>
          <?php endif; ?>
        </section>
      <?php endif; ?>
    </main>
    <?php if ($isAdmin): ?>
      <script src="admin.js?v=<?= admin_escape((string) filemtime(__DIR__ . '/admin.js')) ?>" defer></script>
    <?php endif; ?>
  </body>
</html>
