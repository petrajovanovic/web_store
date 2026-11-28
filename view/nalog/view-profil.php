<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$profile = $_output['profile'];
$addressForm = $_output['address_form'];
?>

<section class="auth">
    <div class="auth_box">
        <h1 class="auth_title">My profile</h1>

        <?php if ($_output['profile_message'] !== ''): ?>
            <p role="status"><?= $e($_output['profile_message']) ?></p>
        <?php endif; ?>

        <?php if (!empty($_output['app_errors'])): ?>
            <ul role="alert">
                <?php foreach ($_output['app_errors'] as $error): ?>
                    <li><?= $e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <?php if ($profile !== null): ?>
            <dl class="profile_details">
                <?php foreach ($_output['profile_fields'] as $name => $settings): ?>
                    <dt><?= $e($settings['label']) ?></dt>
                    <dd><?= $e($profile[$name] ?? 'Nije unet') ?></dd>
                <?php endforeach; ?>

                <dt>Adresa</dt>
                <dd>
                    <?php if ($profile['street_name'] !== null): ?>
                        <?= $e($profile['street_name']) ?> <?= $e($profile['number']) ?>,
                        <?= $e($profile['postal_code']) ?> <?= $e($profile['city_name']) ?>
                    <?php else: ?>
                        Nije uneta
                    <?php endif; ?>
                </dd>
            </dl>

            <button type="button"
                    class="profile_address_toggle"
                    data-profile-toggle="profile-form"
                    aria-expanded="<?= $_output['profile_form_open'] ? 'true' : 'false' ?>"
                    aria-controls="profile-form">
                Izmeni podatke
            </button>

            <form class="auth_form profile_edit_form"
                  id="profile-form"
                  method="post"
                  action="<?= FILE_INDEX ?>?modul=profil"
                  <?= $_output['profile_form_open'] ? '' : 'hidden' ?>>
                <input type="hidden" name="action" value="save_profile">
                <input type="hidden" name="address_included" value="1">
                <input type="hidden" name="address_token" value="<?= $e($_SESSION['address_token']) ?>">

                <?php foreach ($_output['profile_fields'] as $name => $settings): ?>
                    <div class="form_group">
                        <label for="profile-<?= $e($name) ?>"><?= $e($settings['label']) ?></label>
                        <input type="<?= $e($settings['type']) ?>"
                               id="profile-<?= $e($name) ?>"
                               name="<?= $e($name) ?>"
                               maxlength="<?= (int) $settings['max'] ?>"
                               value="<?= $e($_output['profile_form'][$name]) ?>"
                               <?= $settings['required'] ? 'required' : '' ?>>
                    </div>
                <?php endforeach; ?>

                <fieldset class="profile_address_fields">
                    <legend>Adresa (opciono)</legend>
                    <p>Za unos adrese popuni ulicu, broj i mesto. Za uklanjanje adrese isprazni sva njena polja.</p>

                    <div class="form_group">
                        <label for="street_name">Ulica</label>
                        <input type="text" id="street_name" name="street_name"
                               maxlength="70" autocomplete="address-line1"
                               value="<?= $e($addressForm['street_name']) ?>">
                    </div>

                    <div class="form_group">
                        <label for="street_number">Broj</label>
                        <input type="text" id="street_number" name="street_number"
                               maxlength="8" value="<?= $e($addressForm['street_number']) ?>">
                    </div>

                    <div class="form_group" id="existing-city-group" <?= $_output['manual_city'] ? 'hidden' : '' ?>>
                        <label for="city_choice">Mesto</label>
                        <input type="text" id="city_choice" name="city_choice"
                               list="city-options" placeholder="Počni da kucaš naziv mesta"
                               autocomplete="off" value="<?= $e($addressForm['city_choice']) ?>"
                               <?= $_output['manual_city'] ? 'disabled' : '' ?>>
                        <datalist id="city-options">
                            <?php foreach ($_output['cities'] as $city): ?>
                                <option value="<?= $e($city['name'] . ' — ' . $city['postal_code']) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    </div>

                    <label class="profile_other_city">
                        <input type="checkbox" id="other_city" name="other_city" value="1"
                               <?= $_output['manual_city'] ? 'checked' : '' ?>>
                        Moje mesto nije na listi
                    </label>

                    <fieldset class="profile_new_city" id="new-city-fields"
                              <?= $_output['manual_city'] ? '' : 'hidden disabled' ?>>
                        <legend>Unesi svoje mesto</legend>

                        <div class="form_group">
                            <label for="new_city_name">Naziv mesta</label>
                            <input type="text" id="new_city_name" name="new_city_name"
                                   maxlength="30" autocomplete="address-level2"
                                   value="<?= $e($addressForm['new_city_name']) ?>">
                        </div>

                        <div class="form_group">
                            <label for="new_postal_code">Poštanski broj</label>
                            <input type="text" id="new_postal_code" name="new_postal_code"
                                   inputmode="numeric" pattern="[0-9]{5}" maxlength="5"
                                   autocomplete="postal-code" title="Unesi poštanski broj od pet cifara"
                                   value="<?= $e($addressForm['new_postal_code']) ?>">
                        </div>
                    </fieldset>
                </fieldset>

                <button type="submit" class="btn">Sačuvaj podatke</button>
            </form>

            <div class="profile_password_section">
                <!-- Postojeći profile.js otvara i ovu formu preko data-profile-toggle. -->
                <button type="button" class="profile_address_toggle"
                        data-profile-toggle="password-form"
                        aria-expanded="<?= $_output['password_form_open'] ? 'true' : 'false' ?>"
                        aria-controls="password-form">Promeni lozinku</button>

                <form id="password-form" class="auth_form profile_edit_form"
                      method="post" action="<?= FILE_INDEX ?>?modul=profil"
                      <?= $_output['password_form_open'] ? '' : 'hidden' ?>>
                    <input type="hidden" name="action" value="change_password">
                    <input type="hidden" name="password_token" value="<?= $e($_SESSION['password_token']) ?>">
                    <div class="form_group">
                        <label for="current-password">Stara lozinka</label>
                        <input type="password" id="current-password" name="current_password"
                               autocomplete="current-password" required>
                    </div>
                    <div class="form_group">
                        <label for="new-password">Nova lozinka</label>
                        <input type="password" id="new-password" name="new_password"
                               autocomplete="new-password" minlength="8" maxlength="72" required>
                    </div>
                    <div class="form_group">
                        <label for="new-password-confirm">Ponovi novu lozinku</label>
                        <input type="password" id="new-password-confirm" name="new_password_confirm"
                               autocomplete="new-password" minlength="8" maxlength="72" required>
                    </div>
                    <button type="submit" class="btn">Sačuvaj lozinku</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>

<script src="<?= DIR_PUBLIC_JS ?>profile.js" defer></script>
