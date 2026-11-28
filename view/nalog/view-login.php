<section class="auth">
  <div class="auth_box">
    <h1 class="auth_title">Sign in</h1>

    <?php if (!empty($_output['app_errors'])): ?>
    <ul role="alert">
        <?php foreach ($_output['app_errors'] as $error): ?>
            <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

    <form class="auth_form" method="post" action="<?= FILE_INDEX ?>?modul=login">
      <div class="form_group">
        <label for="email">Email</label>
        <input type="email" id="email" name="email" autocomplete="email" required>
      </div>

      <div class="form_group">
        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="current-password" required>
      </div>

      <button type="submit" class="btn">Sign in</button>
    </form>

    <p class="auth_switch">Need an account? <a href="<?= FILE_INDEX ?>?modul=register">Sign up</a></p>
  </div>
</section>
