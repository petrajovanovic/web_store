<?php
// shortcut function for secure text printing in HTML
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$form = $_output['form'];
?>
<!-- NASLOV STRANICE -->
<section class="page_hero">
    <div class="page_container">
        <nav class="shop_breadcrumb" aria-label="Breadcrumb">
            <a href="<?= FILE_INDEX ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Contact</span>
        </nav>
        <h1 class="page_title">Contact</h1>
        <p class="page_intro">
            We can help with orders, sizing, exchanges, and returns.
            Write us or stop by our boutique in Novi Sad.
        </p>
    </div>
</section>
 
<section class="page_section">
    <div class="page_container contact_layout">
 
        <!-- MARKETING AUTHORISATION HOLDER -->
        <div class="contact_info">
            <div class="contact_card">
                <span class="contact_icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M12 21s-7-6.2-7-11.5A7 7 0 0 1 19 9.5C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/></svg>
                </span>
                <div>
                    <h2 class="contact_card_title">Boutique</h2>
                    <p>Bulevar Oslobođenja 15<br>21000 Novi Sad</p>
                </div>
            </div>
 
            <div class="contact_card">
                <span class="contact_icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/></svg>
                </span>
                <div>
                    <h2 class="contact_card_title">Phone and Viber</h2>
                    <p><a href="tel:+381111234567">+381 11 123 4567</a></p>
                </div>
            </div>
 
            <div class="contact_card">
                <span class="contact_icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="1"/><path d="M3 7l9 6 9-6"/></svg>
                </span>
                <div>
                    <h2 class="contact_card_title">Email</h2>
                    <p><a href="mailto:info@senoritafashion.rs">info@senoritafashion.rs</a></p>
                    <p class="contact_note">We reply within 24 hours on business days.</p>
                </div>
            </div>
 
            <div class="contact_card">
                <span class="contact_icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
                </span>
                <div>
                    <h2 class="contact_card_title">Opening hours</h2>
                    <dl class="contact_hours">
                        <dt>Monday–Friday</dt><dd>10:00 – 20:00</dd>
                        <dt>Saturday</dt><dd>10:00 – 16:00</dd>
                        <dt>Sunday</dt><dd>Closed</dd>
                    </dl>
                </div>
            </div>
        </div>
 
        <!-- Message form -->
        <div class="contact_form_box">
            <?php if ($_output['sent']): ?>
                <div class="contact_success" role="status">
                    <h2 class="contact_form_title">Thanks for the message!</h2>
                    <p>We've received your message and we'll get back to you on the e-mail as soon as possible.</p>
                    <a href="<?= FILE_INDEX ?>?modul=proizvodi" class="home_btn">Continue shopping</a>
                </div>
            <?php else: ?>
                <h2 class="contact_form_title">Send us a message</h2>
 
                <?php if (!empty($_output['app_errors'])): ?>
                    <ul class="page_errors" role="alert">
                        <?php foreach ($_output['app_errors'] as $error): ?>
                            <li><?= $e($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
 
                <form class="contact_form" method="post" action="<?= FILE_INDEX ?>?modul=kontakt">
                    <div class="contact_row">
                        <div class="contact_field">
                            <label for="contact-name">Name</label>
                            <input type="text" id="contact-name" name="name" maxlength="60"
                                   autocomplete="name" required value="<?= $e($form['name']) ?>">
                        </div>
 
                        <div class="contact_field">
                            <label for="contact-email">Email</label>
                            <input type="email" id="contact-email" name="email" maxlength="255"
                                   autocomplete="email" required value="<?= $e($form['email']) ?>">
                        </div>
                    </div>
 
                    <div class="contact_field">
                        <label for="contact-subject">Subject</label>
                        <select id="contact-subject" name="subject" required>
                            <option value="" disabled <?= $form['subject'] === '' ? 'selected' : '' ?>>Select a subject</option>
                            <?php foreach ($_output['subjects'] as $key => $label): ?>
                                <option value="<?= $e($key) ?>" <?= $form['subject'] === $key ? 'selected' : '' ?>><?= $e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
 
                    <div class="contact_field">
                        <label for="contact-message">Message</label>
                        <textarea id="contact-message" name="message" rows="6" minlength="10" maxlength="2000"
                                  required><?= $e($form['message']) ?></textarea>
                    </div>
 
                    <button type="submit" class="contact_submit">Send message</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>
 
<!-- MAPA -->
<section class="contact_map" aria-label="Map showing the boutique location">
    <iframe
        src="https://www.google.com/maps?q=Bulevar+oslobo%C4%91enja+15,+Novi+Sad&amp;output=embed"
        title="Map: Boulevard Liberation 15, Novi Sad"
        loading="lazy"
        referrerpolicy="no-referrer-when-downgrade"></iframe>
</section>