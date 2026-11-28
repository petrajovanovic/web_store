<section class="auth">
  <div class="auth_box">
    <h1 class="auth_title">Sign up</h1>

    <?php if (!empty($_output['app_errors'])): ?>
    <ul role="alert">
        <?php foreach ($_output['app_errors'] as $error): ?>
            <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif;  //ukoliko se lozinke ne poklapaju izbavuje poruku o gresci ?>

    <form id="register-form" class="auth_form" method="post" action="<?= FILE_INDEX ?>?modul=register">
      <div class="form_group">
        <label for="first_name">First name</label>
        <input type="text" id="first_name" name="first_name" autocomplete="given-name" required>
      </div>

      <div class="form_group">
        <label for="last_name">Last name</label>
        <input type="text" id="last_name" name="last_name" autocomplete="family-name" required>
      </div>

      <div class="form_group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" autocomplete="email" required>
      </div>

      <div class="form_group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="new-password" minlength="8" required>
      </div>

      <div class="form_group">
        <label for="password_confirm">Confirm password</label>
        <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required>
      </div>

      <button type="submit" class="btn">Sign up</button>
    </form>

    <script>
        const form = document.getElementById('register-form');
        const password = document.getElementById('password');
        const passwordConfirm = document.getElementById('password_confirm');

        form.addEventListener('submit', (event) => {
          if (password.value !== passwordConfirm.value) {
          event.preventDefault();
          passwordConfirm.setCustomValidity('Lozinke se ne poklapaju.');
          passwordConfirm.reportValidity();
          }
        });

      function clearPasswordError() {
        passwordConfirm.setCustomValidity('');
      }

      password.addEventListener('input', clearPasswordError);
        passwordConfirm.addEventListener('input', clearPasswordError);
      </script>

    <p class="auth_switch">Already have an account? <a href="<?= FILE_INDEX ?>?modul=login">Sign in</a></p>
  </div>
</section>
