<?php
require_once __DIR__ . '/config.php';
nival_start_session();
$csrfToken = nival_csrf_token();
$packageCatalog = require __DIR__ . '/package-catalog.php';
$requestedPackage = $_GET['package'] ?? '';
$selectedPackageKey = is_string($requestedPackage)
    && isset($packageCatalog[$requestedPackage])
    ? $requestedPackage
    : '';
$selectedPackage = $selectedPackageKey !== ''
    ? $packageCatalog[$selectedPackageKey]
    : null;
$pageTitle = $selectedPackage === null
    ? 'Book Your Journey | Nival Travel & Tours'
    : 'Enquire: ' . $selectedPackage['title'] . ' | Nival Travel & Tours';
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="theme-color" content="#09233d" />
    <meta name="description" content="Start planning a Tanzania trip with Nival Travel & Tours." />
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="styles.css?v=3" />
  </head>
  <body>
    <a class="skip-link" href="#main-content">Skip to content</a>
    <header class="site-header">
      <div class="wrap header-inner">
        <a class="brand" href="index.html" aria-label="Nival Travel and Tours home"><img src="nival-logo.png" alt="Nival Travel and Tours" /></a>
        <button class="menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="primary-navigation"><span aria-hidden="true">☰</span></button>
        <nav class="nav" id="primary-navigation" aria-label="Main navigation">
          <a href="index.html">Home</a><a href="about.html">Our Story</a><a href="services.html">Services</a>
          <a href="destinations.html">Destinations</a><a href="packages.html">Packages</a>
          <a href="contact.html">Contact</a><a class="button" href="book.php" aria-current="page">Book Now <span aria-hidden="true">→</span></a>
        </nav>
      </div>
    </header>

    <main id="main-content">
      <section class="page-hero page-hero--short">
        <img class="page-hero-image" src="great-migration-serengeti-game-drive-small.png" alt="Nival safari vehicle among wildebeest on the Serengeti" />
        <div class="page-hero-shade"></div>
        <div class="wrap page-hero-copy">
          <p class="eyebrow"><?= $selectedPackage === null ? 'Book with Nival' : 'Package enquiry' ?></p>
          <h1><?= $selectedPackage === null
              ? 'Begin with your idea of the journey.'
              : 'Enquire about ' . htmlspecialchars($selectedPackage['title'], ENT_QUOTES, 'UTF-8') ?></h1>
          <p><?= $selectedPackage === null
              ? 'Tell us what matters to you and we can shape the next steps around it.'
              : 'Your selected package details are ready. Share your name and email so Nival can follow up.' ?></p>
        </div>
      </section>

      <section class="section">
        <div class="wrap booking-layout">
          <div>
            <p class="eyebrow"><?= $selectedPackage === null ? 'Booking enquiry' : 'Your selected idea' ?></p>
            <h2><?= $selectedPackage === null ? 'Let’s start planning.' : 'Let’s begin with this journey.' ?></h2>
            <p><?= $selectedPackage === null
                ? 'A useful first enquiry includes your preferred dates, destinations, group size and the kind of experience you are looking for.'
                : 'Your selected package is attached. Enter your name and email only; Nival can follow up about dates, group size, availability and pricing.' ?></p>
            <ol class="booking-steps">
              <?php if ($selectedPackage === null): ?>
                <li><strong>Share your plans</strong><span>Tell us what you have in mind.</span></li>
                <li><strong>Review the options</strong><span>Confirm timing, availability and arrangements.</span></li>
                <li><strong>Confirm the details</strong><span>Proceed once the itinerary and terms are agreed.</span></li>
              <?php else: ?>
                <li><strong>Share your contact details</strong><span>Enter your name and email only.</span></li>
                <li><strong>Discuss the arrangements</strong><span>Nival can follow up about your dates and group size.</span></li>
                <li><strong>Confirm when ready</strong><span>Proceed after the itinerary, price and terms are agreed.</span></li>
              <?php endif; ?>
            </ol>
          </div>
          <div class="booking-form-wrap">
            <p class="form-notice" id="booking-notice" role="note">Your request is stored for Nival’s team to review when you receive a reference number. This confirms the enquiry was saved, not that a booking is confirmed. Read our <a href="privacy.html">Privacy Notice</a> and <a href="terms.html">Booking Terms</a>.</p>
            <form id="booking-form" action="submit-booking.php" method="post" aria-describedby="booking-notice">
              <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>" />
              <?php if ($selectedPackage !== null): ?>
                <input type="hidden" name="package" value="<?= htmlspecialchars($selectedPackageKey, ENT_QUOTES, 'UTF-8') ?>" />
                <div class="booking-package-summary">
                  <p class="service-number">SELECTED PACKAGE</p>
                  <h3><?= htmlspecialchars($selectedPackage['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                  <p class="package-meta"><?= htmlspecialchars($selectedPackage['itinerary'], ENT_QUOTES, 'UTF-8') ?></p>
                  <p><?= htmlspecialchars($selectedPackage['description'], ENT_QUOTES, 'UTF-8') ?></p>
                  <p class="booking-package-note">This is a planning example; availability, itinerary and price are confirmed with you before booking.</p>
                </div>
              <?php endif; ?>
              <div class="honeypot" aria-hidden="true">
                <label>Leave this field empty<input type="text" name="website" tabindex="-1" autocomplete="off" /></label>
              </div>
              <fieldset>
                <legend><?= $selectedPackage === null ? 'Your travel plans' : 'Your contact details' ?></legend>
                <div class="form-grid">
                  <label>Your name<input name="name" autocomplete="name" maxlength="120" required /></label>
                  <label>Email address<input name="email" type="email" autocomplete="email" maxlength="254" required /></label>
                  <?php if ($selectedPackage === null): ?>
                    <label>Destination
                      <select name="destination" required>
                        <option value="">Choose a destination</option>
                        <option value="serengeti">Serengeti</option><option value="zanzibar">Zanzibar</option><option value="ngorongoro">Ngorongoro</option><option value="other">Other / not sure yet</option>
                      </select>
                    </label>
                    <label>Number of travellers<input name="travellers" type="number" min="1" max="100" required /></label>
                    <label>Preferred start date<input name="start_date" type="date" /></label>
                    <label>Preferred end date<input name="end_date" type="date" /></label>
                    <label class="form-field-wide">What would you like to experience?<textarea name="message" rows="4" maxlength="5000"></textarea></label>
                  <?php endif; ?>
                </div>
                <?php $submitLabel = $selectedPackage === null ? 'Send booking enquiry' : 'Send package enquiry'; ?>
                <button class="button" type="submit" data-idle-label="<?= htmlspecialchars($submitLabel, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($submitLabel, ENT_QUOTES, 'UTF-8') ?> <span aria-hidden="true">→</span></button>
                <p class="form-response" id="booking-response" role="status" aria-live="polite"></p>
              </fieldset>
            </form>
          </div>
        </div>
      </section>
    </main>

    <footer class="site-footer">
      <div class="wrap footer-grid">
        <div class="footer-about"><a class="footer-brand" href="index.html">NIVAL TRAVEL &amp; TOURS</a><p>Thoughtful journeys through Tanzania and beyond.</p></div>
        <div class="footer-links"><h2>Explore</h2><a href="about.html">Our Story</a><a href="services.html">Services</a><a href="destinations.html">Destinations</a><a href="packages.html">Packages</a></div>
        <div class="footer-links"><h2>Plan with us</h2><a href="contact.html">Contact</a><a href="book.php">Book Now</a><a href="tel:+255754070088">Call 0754070088</a><a href="mailto:vinlettanzania@gmail.com">Email Nival</a><a href="privacy.html">Privacy notice</a><a href="terms.html">Booking terms</a><span class="footer-social">Instagram: Nival Travel and Tours</span></div>
      </div>
      <div class="wrap footer-bottom"><span>© <span class="current-year"></span> Nival Travel &amp; Tours.</span><span>All rights reserved.</span></div>
    </footer>
    <a class="whatsapp-float" href="https://wa.me/255754070088?text=Hello%20Nival%20Travel%20%26%20Tours%2C%20I%27d%20like%20help%20planning%20a%20trip." target="_blank" rel="noopener noreferrer" aria-label="Chat with Nival on WhatsApp">
      <img class="whatsapp-icon" src="assets/whatsapp.svg" alt="" aria-hidden="true" /><span>Chat with us</span>
    </a>
    <script src="site.js" defer></script>
    <script src="booking.js" defer></script>
  </body>
</html>
