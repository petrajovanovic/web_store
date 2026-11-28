<!-- NASLOV STRANICE -->
<section class="page_hero">
    <div class="page_container">
        <nav class="shop_breadcrumb" aria-label="Putanja">
            <a href="<?= FILE_INDEX ?>">Home</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Shipping and returns</span>
        </nav>
        <h1 class="page_title">Shipping and returns</h1>
        <p class="page_intro">
            Sve što treba da znate o tome kako vaša porudžbina stiže do vas
            i kako možete da zamenite ili vratite proizvod.
        </p>
        <p class="page_updated">Poslednja izmena: 24. novembar 2026.</p>
    </div>
</section>

<section class="page_section">
    <div class="page_container">

        <!-- UKRATKO - cetiri najvaznije informacije -->
        <ul class="delivery_highlights" aria-label="Ukratko">
            <li class="delivery_highlight">
                <span class="delivery_icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M3 7h11v9H3zM14 10h4l3 3v3h-7M7 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4zM17.5 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4z"/></svg>
                </span>
                <p class="delivery_highlight_title">2–4 radna dana</p>
                <p class="delivery_highlight_text">Dostava na teritoriji cele Srbije</p>
            </li>
            <li class="delivery_highlight">
                <span class="delivery_icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M20 12v8H4v-8M2 7h20v5H2zM12 20V7M12 7H8a2.5 2.5 0 1 1 0-5c3 0 4 5 4 5zM12 7h4a2.5 2.5 0 1 0 0-5c-3 0-4 5-4 5z"/></svg>
                </span>
                <p class="delivery_highlight_title">Besplatna dostava</p>
                <p class="delivery_highlight_text">Za porudžbine preko 8.000 RSD</p>
            </li>
            <li class="delivery_highlight">
                <span class="delivery_icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M2 6h20v12H2zM2 10h20M6 15h4"/></svg>
                </span>
                <p class="delivery_highlight_title">Plaćanje pouzećem</p>
                <p class="delivery_highlight_text">Gotovinom, kuriru pri preuzimanju</p>
            </li>
            <li class="delivery_highlight">
                <span class="delivery_icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24"><path d="M3 12a9 9 0 1 0 3-6.7M3 4v5h5"/></svg>
                </span>
                <p class="delivery_highlight_title">14 dana za povrat</p>
                <p class="delivery_highlight_text">Od dana kada primite paket</p>
            </li>
        </ul>

        <div class="terms_layout">

            <!-- SADRZAJ - linkovi na delove stranice -->
            <nav class="terms_toc" aria-label="Sadržaj">
                <p class="terms_toc_title">Sadržaj</p>
                <ol>
                    <li><a href="#dostava">Dostava</a></li>
                    <li><a href="#cena-dostave">Cena dostave</a></li>
                    <li><a href="#pracenje">Praćenje porudžbine</a></li>
                    <li><a href="#preuzimanje">Preuzimanje paketa</a></li>
                    <li><a href="#zamena">Zamena veličine</a></li>
                    <li><a href="#povrat">Povrat proizvoda</a></li>
                    <li><a href="#reklamacija">Reklamacija</a></li>
                </ol>
            </nav>

            <article class="terms_content">

                <section id="dostava" class="terms_section">
                    <h2><span class="terms_number">01</span> Dostava</h2>
                    <p>
                        Porudžbine šaljemo kurirskom službom na teritoriji cele Republike Srbije.
                        Paket stiže najčešće u roku od 2 do 4 radna dana od kada potvrdite porudžbinu.
                    </p>
                    <p>
                        Porudžbine potvrđene radnim danom do 14 časova šaljemo isti dan. Porudžbine potvrđene
                        posle 14 časova, vikendom ili praznikom šaljemo prvog sledećeg radnog dana.
                    </p>
                </section>

                <section id="cena-dostave" class="terms_section">
                    <h2><span class="terms_number">02</span> Cena dostave</h2>
                    <table class="delivery_table">
                        <thead>
                            <tr>
                                <th scope="col">Iznos porudžbine</th>
                                <th scope="col">Cena dostave</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>do 8.000 RSD</td>
                                <td>390 RSD</td>
                            </tr>
                            <tr>
                                <td>preko 8.000 RSD</td>
                                <td><strong>Besplatno</strong></td>
                            </tr>
                        </tbody>
                    </table>
                    <p>
                        Dostavu plaćate kuriru prilikom preuzimanja paketa, zajedno sa iznosom porudžbine.
                        Sve cene na sajtu su izražene u dinarima i sadrže PDV.
                    </p>
                </section>

                <section id="pracenje" class="terms_section">
                    <h2><span class="terms_number">03</span> Praćenje porudžbine</h2>
                    <p>
                        Status porudžbine uvek možete da proverite na stranici
                        <a href="<?= FILE_INDEX ?>?modul=moje-porudzbine">My orders</a>, kada ste prijavljeni.
                        Porudžbina prolazi kroz sledeće korake:
                    </p>
                    <ol class="delivery_steps delivery_status">
                        <li>
                            <strong>Primljena</strong>
                            <span>Porudžbina je stigla do nas.</span>
                        </li>
                        <li>
                            <strong>U pripremi</strong>
                            <span>Proveravamo i pakujemo vaše proizvode.</span>
                        </li>
                        <li>
                            <strong>Poslata</strong>
                            <span>Paket je predat kurirskoj službi.</span>
                        </li>
                        <li>
                            <strong>Isporučena</strong>
                            <span>Paket je stigao na vašu adresu.</span>
                        </li>
                    </ol>
                </section>

                <section id="preuzimanje" class="terms_section">
                    <h2><span class="terms_number">04</span> Preuzimanje paketa</h2>
                    <p>
                        Kurir vas pre dolaska kontaktira na broj telefona koji ste uneli prilikom poručivanja.
                        Ako niste kod kuće, pokušaće dostavu još jednom narednog radnog dana.
                    </p>
                    <p>
                        Pre nego što potpišete prijem, proverite da paket nije oštećen. Ako jeste, sačinite
                        zapisnik sa kurirom i javite nam se, a mi ćemo vam bez troškova poslati novi proizvod.
                    </p>
                </section>

                <section id="zamena" class="terms_section">
                    <h2><span class="terms_number">05</span> Zamena veličine</h2>
                    <p>
                        Ako vam veličina ne odgovara, možete je zameniti u roku od 14 dana od prijema paketa.
                        Pre poručivanja pogledajte <a href="#vodic-za-velicine" data-size-guide>Vodič za veličine</a>.
                    </p>
                    <ul>
                        <li>pišite nam preko stranice <a href="<?= FILE_INDEX ?>?modul=kontakt">Contact</a>, sa temom „Zamena ili povrat“ i brojem porudžbine,</li>
                        <li>navedite koju veličinu želite umesto postojeće,</li>
                        <li>vratite proizvod na našu adresu, a novu veličinu šaljemo čim paket stigne do nas,</li>
                        <li>troškove slanja nove veličine snosimo mi.</li>
                    </ul>
                </section>

                <section id="povrat" class="terms_section">
                    <h2><span class="terms_number">06</span> Povrat proizvoda</h2>
                    <p>
                        U skladu sa Zakonom o zaštiti potrošača, imate pravo da odustanete od kupovine u roku
                        od 14 dana od dana prijema proizvoda, bez navođenja razloga.
                    </p>

                    <ol class="delivery_steps">
                        <li>
                            <strong>Javite nam se</strong>
                            <span>Preko stranice <a href="<?= FILE_INDEX ?>?modul=kontakt">Contact</a>, sa temom „Zamena ili povrat“ i brojem porudžbine.</span>
                        </li>
                        <li>
                            <strong>Spakujte proizvod</strong>
                            <span>Nekorišćen, neopran i sa originalnim etiketama.</span>
                        </li>
                        <li>
                            <strong>Pošaljite paket</strong>
                            <span>Na adresu Senorita Fashion, Bulevar Oslobođenja 15, 21000 Novi Sad.</span>
                        </li>
                        <li>
                            <strong>Vraćamo novac</strong>
                            <span>Najkasnije 14 dana od kada vraćeni proizvod stigne do nas.</span>
                        </li>
                    </ol>

                    <p>
                        Troškove slanja vraćenog proizvoda snosi kupac, osim kada je proizvod oštećen ili
                        pogrešno poslat. Proizvodi koji su nošeni, prani ili nemaju originalne etikete ne mogu da se vrate.
                    </p>
                </section>

                <section id="reklamacija" class="terms_section">
                    <h2><span class="terms_number">07</span> Reklamacija</h2>
                    <p>
                        Ako ste dobili oštećen proizvod ili proizvod koji niste poručili, javite nam se što pre,
                        uz broj porudžbine i fotografiju proizvoda. Troškove slanja u tom slučaju snosimo mi.
                    </p>
                    <p>
                        Na reklamaciju odgovaramo u roku od 8 dana, a rešavamo je najkasnije u roku od 15 dana
                        od kada je primimo. Više o pravima kupaca pročitajte u
                        <a href="<?= FILE_INDEX ?>?modul=uslovi-koriscenja">Uslovima korišćenja</a>.
                    </p>
                </section>

            </article>
        </div>

        <!-- KONTAKT NA DNU -->
        <div class="delivery_help">
            <div>
                <h2 class="delivery_help_title">Imate pitanje o porudžbini?</h2>
                <p class="delivery_help_text">
                    Pišite nam na <a href="mailto:info@senoritafashion.rs">info@senoritafashion.rs</a>
                    ili nas pozovite na <a href="tel:+381111234567">+381 11 123 4567</a>,
                    radnim danima od 10 do 20 i subotom od 10 do 16 časova.
                </p>
            </div>
            <a href="<?= FILE_INDEX ?>?modul=kontakt" class="delivery_help_btn">Pišite nam</a>
        </div>

    </div>
</section>