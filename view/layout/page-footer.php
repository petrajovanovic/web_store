    </main>
  <footer class="footer">
    <div class="footer_contents">

      <div class="footer_columns">

        <!-- column 1 -->
        <div class="footer_logo">
          <!-- logo -->
          <a href="<?= FILE_INDEX ?>" class="footer_logo" title="Home page">
            <img src="<?= DIR_PUBLIC_IMAGES ?>bez_logo.svg" alt="Senorita">
          </a>

          <p class="footer_description">
            Timeless elegance for the modern woman. Our pieces are designed
            to bring out your natural beauty and confidence.
          </p>

          <!-- social medias: links -->
          <ul class="footer_social">
            <li>
              <a href="https://www.instagram.com/" target="_blank" rel="noopener" aria-label="Instagram" title="Instagram">
                <img src="<?= DIR_PUBLIC_IMAGES ?>instagram.png" alt="">
              </a>
            </li>
            <li>
              <a href="https://www.facebook.com/" target="_blank" rel="noopener" aria-label="Facebook" title="Facebook">
                <img src="<?= DIR_PUBLIC_IMAGES ?>facebook.png" alt="">
              </a>
            </li>
            <li>
              <a href="https://www.pinterest.com/" target="_blank" rel="noopener" aria-label="Pinterest" title="Pinterest">
                <img src="<?= DIR_PUBLIC_IMAGES ?>tiktok.png" alt="">
              </a>
            </li>
          </ul>
        </div>

        <!-- column 2 -->
        <nav class="footer_column" aria-label="Shop">
          <h3 class="footer_header">Shopping</h3>
          <ul class="footer_links">
<li><a href="<?= FILE_INDEX ?>?module=products">New collection</a></li>
<li><a href="<?= FILE_INDEX ?>?module=producers&amp;category=skirts-and-dresses">All dresses</a></li>
<li><a href="<?= FILE_INDEX ?>?module=products&amp;category=accessories">Accessories</a></li>
<li><a href="#vodic-za-velicine" data-size-guide>Size guide</a></li>          </ul>
        </nav>

        <!-- column 3-->
        <nav class="footer_column" aria-label="Help">
          <h3 class="footer_header">Help</h3>
          <ul class="footer_links">
            <li><a href="<?= FILE_INDEX ?>?modul=kontakt">Contact</a></li>
            <li><a href="<?= FILE_INDEX ?>?module=delivery-and-return">Shipping and returns</a></li>
            <li><a href="<?= FILE_INDEX ?>?modul=cesta-pitanja">Frequently asked questions</a></li>
            <li><a href="<?= FILE_INDEX ?>?modul=uslovi-koriscenja">Terms of use</a></li>          </ul>
        </nav>

        <!-- column 4-->
        <div class="footer_column">
          <h3 class="footer_header">Contact information</h3>
          <address class="footer_contact">
            <ul>
              <li>
                <img src="<?= DIR_PUBLIC_IMAGES ?>location.png" alt="">
                <span>Bulevar Oslobodjenja 15, Novi Sad</span>
              </li>
              <li>
                <img src="<?= DIR_PUBLIC_IMAGES ?>viber.png" alt="">
                <a href="tel:+381111234567">+381 11 123 4567</a>
              </li>
              <li>
                <img src="<?= DIR_PUBLIC_IMAGES ?>email.png" alt="">
                <a href="mailto:info@senoritafashion.rs">info@senoritafashion.rs</a>
              </li>
            </ul>
          </address>
        </div>

      </div>

      <!-- autorka prava - donji deo -->
      <div class="footer_down">
        <p>&copy; 2026 Senorita Fashion. All rights reserved.</p>
      </div>

    </div>
  </footer>
    <?php include(DIR_VIEW . 'katalog/size-guide.php'); // tabela velicina - iskacuci prozor ?>


</body>
</html>