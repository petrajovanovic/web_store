<!-- NASLOV STRANICE -->
<section class="page_hero">
    <div class="page_container">
        <nav class="shop_breadcrumb" aria-label="Breadcrumb">
            <a href="<?= FILE_INDEX ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Shipping and returns</span>
        </nav>
        <h1 class="page_title">Shipping and returns</h1>
        <p class="page_intro">
            Find out when to expect your order and how to request an exchange or return.
        </p>
        <p class="page_updated">Last modified: November 24, 2026.</p>
    </div>
</section>

<section class="page_section">
    <div class="page_container">

        <!-- UKRATKO - cetiri najvaznije informacije -->
        <ul class="delivery_highlights" aria-label="At a glance">
            <li class="delivery_highlight">
                <span class="delivery_icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7M7 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM17.5 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/></svg>
                </span>
                <p class="delivery_highlight_title">2–4 business days</p>
                <p class="delivery_highlight_text">Delivery throughout Serbia</p>
            </li>
            <li class="delivery_highlight">
                <span class="delivery_icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M20 12v8H4v-8M2 7h20v5H2zM12 20V7M12 7H8a2.5 2.5 0 1 1 0-5c3 0 4 5 4 5zM12 7h4a2.5 2.5 0 1 0 0-5c-3 0-4 5-4 5z"/></svg>
                </span>
                <p class="delivery_highlight_title">Free delivery</p>
                <p class="delivery_highlight_text">For orders over 8,000 RSD</p>
            </li>
            <li class="delivery_highlight">
                <span class="delivery_icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M2 6h20v12H2zM2 10h20M6 15h4"/></svg>
                </span>
                <p class="delivery_highlight_title">Cash on delivery</p>
                <p class="delivery_highlight_text">Pay the courier in cash</p>
            </li>
            <li class="delivery_highlight">
                <span class="delivery_icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5"/></svg>
                </span>
                <p class="delivery_highlight_title">14 days to return</p>
                <p class="delivery_highlight_text">From the day you receive the package</p>
            </li>
        </ul>

        <div class="terms_layout">

            <!-- Contents - links to pages -->
            <nav class="terms_toc" aria-label="Contents">
                <p class="terms_toc_title">Contents</p>
                <ol>
                    <li><a href="#dostava">Shipping</a></li>
                    <li><a href="#cena-dostave">Delivery price</a></li>
                    <li><a href="#pracenje">Track your order</a></li>
                    <li><a href="#preuzimanje">Receiving your parcel</a></li>
                    <li><a href="#zamena">Size exchanges</a></li>
                    <li><a href="#povrat">Returns</a></li>
                    <li><a href="#reklamacija">Complaints</a></li>
                </ol>
            </nav>

            <article class="terms_content">

                <section id="dostava" class="terms_section">
                    <h2><span class="terms_number">01</span> Shipping</h2>
                    <p>
                        We ship by courier throughout Serbia. Parcels usually arrive within 2 to 4 business days after you confirm your order.
                    </p>
                    <p>
                        We ship orders confirmed by 2:00 p.m. on a business day the same day. Orders confirmed later, on weekends, or on holidays ship the next business day.
                    </p>
                </section>

                <section id="cena-dostave" class="terms_section">
                    <h2><span class="terms_number">02</span> Delivery price</h2>
                    <table class="delivery_table">
                        <thead>
                            <tr>
                                <th scope="col">Amount of the order</th>
                                <th scope="col">Delivery price</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>up to 8,000 RSD</td>
                                <td>390 RSD</td>
                            </tr>
                            <tr>
                                <td>over 8,000 RSD</td>
                                <td><strong>Free</strong></td>
                            </tr>
                        </tbody>
                    </table>
                    <p>
                        Pay the courier for both the order and shipping when your parcel arrives. All prices are in Serbian dinars and include VAT.
                    </p>
                </section>

                <section id="pracenje" class="terms_section">
                    <h2><span class="terms_number">03</span> Track your order</h2>
                    <p>
                        Sign in and open <a href="<?= FILE_INDEX ?>?modul=moje-porudzbine">My orders</a> to check your order status. Your order goes through these steps.
                    </p>
                    <ol class="delivery_steps delivery_status">
                        <li>
                            <strong>Received</strong>
                            <span>We received your order.</span>
                        </li>
                        <li>
                            <strong>Processing</strong>
                            <span>We're checking and packing your products.</span>
                        </li>
                        <li>
                            <strong>Shipped</strong>
                            <span>The package is handed over to the courier service.</span>
                        </li>
                        <li>
                            <strong>Delivered</strong>
                            <span>The package has arrived at your address.</span>
                        </li>
                    </ol>
                </section>

                <section id="preuzimanje" class="terms_section">
                    <h2><span class="terms_number">04</span> Receiving your parcel</h2>
                    <p>
                        The courier will call the number you entered at checkout before arriving. If you are away, the courier will try again the next business day.
                    </p>
                    <p>
                        Check for damage before signing for the parcel. If you find damage, document it with the courier and contact us. We will send a replacement at no cost.
                    </p>
                </section>

                <section id="zamena" class="terms_section">
                    <h2><span class="terms_number">05</span> Size exchanges</h2>
                    <p>
                        If the size does not fit, you can exchange it within 14 days of receiving the parcel. Check the <a href="#vodic-za-velicine" data-size-guide>size guide</a> before ordering.
                    </p>
                    <ul>
                        <li>Use the <a href="<?= FILE_INDEX ?>?modul=kontakt">Contact</a> page, select Exchange or return, and include your order number.</li>
                        <li>Tell us which size you need.</li>
                        <li>Send the item back. We will ship the new size when we receive your return.</li>
                        <li>We cover shipping for the replacement size.</li>
                    </ul>
                </section>

                <section id="povrat" class="terms_section">
                    <h2><span class="terms_number">06</span> Returns</h2>
                    <p>
                        Under the Consumer Protection Act, you may withdraw from a purchase within 14 days of receiving the product without giving a reason.
                    </p>

                    <ol class="delivery_steps">
                        <li>
                            <strong>Contact us</strong>
                            <span>Use the <a href="<?= FILE_INDEX ?>?modul=kontakt">Contact</a> page, select Exchange or return, and include your order number.</span>
                        </li>
                        <li>
                            <strong>Pack the product</strong>
                            <span>Unused, unwashed and with original labels.</span>
                        </li>
                        <li>
                            <strong>Send package</strong>
                            <span>Send it to Senorita Fashion, Bulevar Oslobođenja 15, 21000 Novi Sad.</span>
                        </li>
                        <li>
                            <strong>Refund</strong>
                            <span>We issue a refund within 14 days of receiving the return.</span>
                        </li>
                    </ol>

                    <p>
                        The customer pays return shipping unless the product is damaged or we sent the wrong item. Items that have been worn or washed, or are missing their original tags, are ineligible for return.
                    </p>
                </section>

                <section id="reklamacija" class="terms_section">
                    <h2><span class="terms_number">07</span> Complaints</h2>
                    <p>
                        If you receive a damaged or incorrect item, contact us as soon as possible with your order number and a photo. We will cover the shipping costs.
                    </p>
                    <p>
                        We respond to complaints within 8 days and resolve them within 15 days of receipt. Learn more about customer rights in our <a href="<?= FILE_INDEX ?>?modul=uslovi-koriscenja">terms of use</a>.
                    </p>
                </section>

            </article>
        </div>

        <!-- CONTACT AT THE DEAD -->
        <div class="delivery_help">
            <div>
                <h2 class="delivery_help_title">Do you have a question about the order?</h2>
                <p class="delivery_help_text">
                    Email <a href="mailto:info@senoritafashion.rs">info@senoritafashion.rs</a> or call <a href="tel:+381111234567">+381 11 123 4567</a>. We are available weekdays from 10:00 a.m. to 8:00 p.m. and Saturdays from 10:00 a.m. to 4:00 p.m.
                </p>
            </div>
            <a href="<?= FILE_INDEX ?>?modul=kontakt" class="delivery_help_btn">Write to us.</a>
        </div>

    </div>
</section>