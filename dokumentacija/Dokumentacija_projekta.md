# Senorita Fashion

Projektna dokumentacija veb aplikacije za prodaju ženske odeće, obuće i aksesoara.

| Stavka | Opis |
|---|---|
| Tema | Katalog proizvoda, onlajn poručivanje i administracija prodavnice |
| Tehnologije | PHP, MySQL/MariaDB, HTML, CSS i JavaScript |
| Lokalno okruženje | XAMPP sa Apache serverom i phpMyAdminom |
| Baza podataka | `senorita_fashion` |

## Sadržaj

1. [Opis sistema](#1-opis-sistema)
2. [Moduli](#2-moduli)
3. [Kontrola pristupa](#3-kontrola-pristupa)
4. [Podaci i model baze](#4-podaci-i-model-baze)
5. [Statistika i pregled prodavnice](#5-statistika-i-pregled-prodavnice)
6. [Arhitektura sistema](#6-arhitektura-sistema)
7. [Glavni tokovi rada](#7-glavni-tokovi-rada)
8. [Pretraga, sortiranje i straničenje](#8-pretraga-sortiranje-i-straničenje)
9. [Bezbednost](#9-bezbednost)
10. [Instalacija i pokretanje](#10-instalacija-i-pokretanje)

## 1. Opis sistema

Senorita Fashion omogućava posetiocu da pronađe proizvod, vidi raspoložive veličine i pregleda detalje artikla. Prijavljeni kupac može da sačuva omiljene proizvode, upravlja korpom, poruči proizvode i prati obradu porudžbine. Administrator vodi katalog i zalihe, obrađuje porudžbine i pregleda podatke o kupcima i poruke iz kontakt forme.

## 2. Moduli

| Modul | Funkcionalnosti |
|---|---|
| Katalog | Početna strana, lista proizvoda, pretraga, filteri, sortiranje i detalji proizvoda |
| Nalog | Registracija, prijava, odjava, uređivanje profila i promena lozinke |
| Omiljeni proizvodi | Dodavanje i uklanjanje artikala iz liste želja |
| Korpa i poručivanje | Izbor veličine, promena količine, unos podataka za dostavu i potvrda kupovine |
| Porudžbine | Istorija kupovine, detalji i praćenje statusa sopstvene porudžbine |
| Administracija | Pregled prodavnice, proizvodi i zalihe, kategorije i boje, porudžbine, korisnici i kontakt poruke |
| Informativne stranice | Kontakt, česta pitanja, uslovi korišćenja i dostava i povrat |

## 3. Kontrola pristupa

Posetilac bez naloga ima pristup javnom delu prodavnice. Kupac se prijavljuje preko stranice za prijavu, a njegova aktivna sesija povezuje zahteve sa nalogom. Administrator ima dodatni pristup admin panelu. U bazi se uloge vode kao `customer` i `admin`.

| Funkcionalnost | Posetilac | Kupac | Administrator |
|---|:---:|:---:|:---:|
| Katalog i informativne stranice | Da | Da | Da |
| Registracija i prijava | Da | | |
| Korpa, omiljeni proizvodi i poručivanje | | Da | |
| Sopstveni profil i pregled sopstvenih porudžbina | | Da | |
| Upravljanje katalogom i obrada porudžbina | | | Da |
| Pregled korisnika, kontakt poruka i statistike | | | Da |

Tabela prikazuje namenu svakog korisničkog režima. Admin moduli koriste serversku proveru `common_require_admin()`. Pri prikazu detalja kupčeve porudžbine upit ograničava rezultat na porudžbine prijavljenog korisnika. Nepostojeća ili tuđa porudžbina vraća HTTP 404.

## 4. Podaci i model baze

| Oblast | Tabele | Podaci |
|---|---|---|
| Nalog i adresa | `user`, `adress`, `city` | Podaci o korisniku, heš lozinke, uloga, adresa i mesto |
| Katalog i zalihe | `item`, `category`, `color`, `size`, `item_size` | Naziv, opis, cena, slika, kategorija, boja i količina po veličini |
| Korpa | `cart`, `cart_has_items` | Vlasnik korpe, izabrane varijante i količine |
| Lista želja | `wish_list`, `wish_list_has_item` | Veza korisničke liste sa proizvodima i vreme dodavanja |
| Porudžbine | `orders`, `order_item`, `order_status_history` | Dostava, plaćanje, ukupan iznos, stavke i vreme promena statusa |
| Kontakt | `contact_message` | Podaci poslati kroz kontakt formu |

Proizvod pripada jednoj kategoriji i ima jednu boju. Tabela `item_size` povezuje proizvod sa veličinom i čuva trenutno stanje zalihe za taj par. Stavka korpe i stavka porudžbine upućuju na tu varijantu, pa različite veličine istog artikla mogu imati različite količine.

Korisnik može imati više porudžbina. Svaka porudžbina može imati više stavki i više zapisa o promeni statusa. Pri kupovini se čuvaju podaci za dostavu i kopije podataka o stavkama, uključujući naziv i cenu u trenutku kupovine. Tako istorija kupovine ostaje tačna i posle izmene profila ili kataloga.

Konačna šema, šifarnici i demonstracioni administrator nalaze se u fajlu [struktura.sql](../baza/struktura.sql). Početni katalog i zalihe po veličinama nalaze se u fajlu [proizvodi.sql](../baza/proizvodi.sql).

## 5. Statistika i pregled prodavnice

Početna strana admin panela prikazuje broj aktivnih i sakrivenih proizvoda, zbir komada na stanju za aktivne proizvode, broj kupaca i broj kontakt poruka. Izdvaja do deset varijanti sa tri ili manje komada na stanju, pet najnovijih porudžbina i broj primljenih porudžbina koje čekaju obradu.

Lista porudžbina prikazuje zbirne podatke i brojeve po statusima. Zbir iznosa u tom pregledu obuhvata porudžbine koje nisu otkazane. Podaci se prikazuju kao kartice i tabele u admin panelu.

Stranica **Izveštaji** u admin panelu prikazuje broj porudžbina po mesecima, vrednost isporučenih porudžbina po mesecima, raspodelu po statusima i do osam najprodavanijih proizvoda po broju isporučenih komada. Filter Od–Do koristi datum kreiranja porudžbine i uključuje oba dana. Početni period obuhvata tekući mesec i prethodnih jedanaest kalendarskih meseci.

Chart.js iscrtava stubove sa šarom, nazivima i strelicama do pripadajućih stubova. Brojčane vrednosti su ispisane uz stubove, a svaki grafikon ima i HTML tabelu sa istim podacima.

## 6. Arhitektura sistema

Aplikacija koristi jedan ulazni fajl, [index.php](../index.php). Parametar `modul` iz URL-a određuje koji se PHP modul učitava. Početna strana se otvara kada parametar izostane, a nepoznati modul vodi na stranicu 404.

| Lokacija | Odgovornost |
|---|---|
| `index.php` | Povezivanje sa bazom, pokretanje sesije, mapa ruta i sastavljanje stranice |
| `model/` | Moduli obrađuju zahteve, proveravaju pristup i unos, pozivaju SQL upite i biraju prikaz |
| `core/` | Zajedničke funkcije za rad sa bazom, nalog, poručivanje, administraciju i praćenje statusa |
| `view/` | HTML/PHP šabloni i komponente prikaza |
| `public/` | CSS, JavaScript i slike |
| `baza/` | Konačna šema, šifarnici i SQL za unos proizvoda |

Direktorijumi `model/` i `view/` grupisani su po funkcionalnim celinama `admin`, `katalog`, `nalog`, `korpa`, `porudzbine`, `omiljeno`, `info` i `greske`. Prikazi u `view/layout/` čine zajednički okvir stranica, dok `view/zajednicko/` sadrži zajednički prikaz koraka. Fajlovi u `model/` objedinjuju obradu zahteva i deo pristupa podacima.

Na primer, zahtev `index.php?modul=proizvodi` preko mape ruta učitava [modul kataloga](../model/katalog/model-proizvodi.php). Modul čita filtere, priprema upite i prosleđuje rezultate kroz `$_output`. [Prikaz kataloga](../view/katalog/view-proizvodi.php) ispisuje kartice proizvoda unutar zajedničkog okvira stranice.

## 7. Glavni tokovi rada

### 7.1 Registracija i kupovina

1. Kupac otvara nalog i prijavljuje se.
2. U katalogu bira proizvod i raspoloživu veličinu, pa ga dodaje u korpu.
3. U korpi proverava stavke i količine. Pri poručivanju unosi ili potvrđuje kontakt i adresu za dostavu. Plaćanje je pouzećem.
4. Server ponovo proverava korpu i raspoložive zalihe. Kreiranje porudžbine, upis stavki, umanjenje zaliha i pražnjenje korpe čine jednu transakciju.
5. Kupac dobija potvrdu i porudžbinu može kasnije da pronađe u odeljku „Moje porudžbine“. Jedinstveni ključ potvrde sprečava dupliranje kupovine pri ponovljenom zahtevu.

### 7.2 Obrada i praćenje porudžbine

Nova porudžbina dobija status „Primljena“. Redovan tok je **Primljena → U pripremi → Poslata → Isporučena**. Otkazivanje je moguće iz statusa „Primljena“ ili „U pripremi“. Statusi „Isporučena“ i „Otkazana“ završavaju tok. Kupac na stranici za praćenje vidi trenutno stanje i zabeležena vremena promena.

### 7.3 Upravljanje proizvodima

Administrator dodaje ili menja naziv, opis, cenu, kategoriju, boju, sliku i zalihe po veličinama. Dodavanje i izmena dele formu i validaciju. Kod novog proizvoda slika je obavezna, dok postojeći proizvod može zadržati svoju sliku.

Ako je proizvod povezan sa korpom ili porudžbinom, akcija brisanja ga sakriva iz kataloga. Administrator može kasnije da ga vrati u prodavnicu. Proizvod koji se više nigde ne koristi može se fizički obrisati. Slike proizvoda čuvaju se u `public/images/products/`, odakle ih katalog učitava.

## 8. Pretraga, sortiranje i straničenje

| Stranica | Mogućnosti | Po strani |
|---|---|---:|
| Katalog | Pretraga, filtriranje i sortiranje proizvoda | 9 |
| Admin proizvodi | Pretraga, filtriranje i sortiranje kataloga | 15 |
| Admin porudžbine | Pretraga, jezičci po statusu i sortiranje | 15 |
| Admin korisnici | Pretraga, sortiranje i pregled korisnika | 15 |
| Admin poruke | Pretraga, sortiranje i pregled kontakt poruka | 10 |

Glavna navigacija vodi kroz javni deo prodavnice, a admin panel ima zaseban bočni meni. Putanja u zaglavlju stranica za dodavanje i izmenu proizvoda vodi nazad na admin listu proizvoda.

## 9. Bezbednost

- Serverske provere uloge ograničavaju pristup admin akcijama, a provera vlasništva ograničava pristup porudžbinama.
- Lozinke se čuvaju kao heševi. PHP funkcija `password_verify()` proverava unetu lozinku, a ID sesije menja se nakon uspešne prijave.
- Vrednosti koje korisnik unosi prosleđuju se SQL upitima preko pripremljenih parametara. Opcije sortiranja biraju se iz unapred definisanih vrednosti.
- Promene kao što su potvrda kupovine, izmena lozinke i brisanje proizvoda koriste POST zahteve i proveru tokena. Tekstualne vrednosti se pri ispisu u šablonima obrađuju funkcijom `htmlspecialchars()` gde je predviđeno.
- Prilikom otpremanja slike proveravaju se veličina i tip sadržaja. Sačuvana slika dobija generisano ime i služi za javni prikaz u katalogu.

## 10. Instalacija i pokretanje

1. Smestiti projekat u direktorijum `C:/xampp/htdocs/pocetna` i pokrenuti Apache i MySQL u XAMPP-u.
2. U phpMyAdminu napraviti praznu bazu `senorita_fashion` sa kodiranjem `utf8mb4` i izabrati je.
3. Uvesti [struktura.sql](../baza/struktura.sql), pa [proizvodi.sql](../baza/proizvodi.sql). Prvi fajl kreira tabele i unosi šifarnike i demonstracioni admin nalog. Drugi unosi proizvode i zalihe po veličinama. Oba fajla namenjena su početnoj instalaciji u praznu bazu.
4. Otvoriti [početnu stranu](http://localhost/pocetna/) ili [admin panel](http://localhost/pocetna/index.php?modul=admin). Podaci za lokalnu prijavu administratora navedeni su na vrhu fajla `struktura.sql`. Kupac može da otvori nalog kroz aplikaciju. Ako lokalna baza koristi drugačije podatke za povezivanje, uskladiti ih u `index.php`.
