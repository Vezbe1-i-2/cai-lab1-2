# Laboratorijske vežbe: Timski razvoj (GitHub Flow) i CI/CD Deployment

Cilj vežbi je da kao tim od 3 člana savladate savremeni tok razvoja softvera koristeći **GitHub organizaciju**, rad sa granama, *Pull Request*-ove, pregled koda (*Code Review*) i automatsko postavljanje aplikacije na internet (**Render** za PHP backend i **GitHub Pages** za Svelte 5 frontend).

> **Napomena:** Početni kod aplikacije (šablon) je već pripremljen u ovom repozitorijumu kako biste se fokusirali na **timski proces rada, upravljanje verzijama i automatizaciju isporuke softvera (CI/CD)**, a ne na pisanje aplikacije od nule.

---

### Podaci o timu (Popuniti pre predaje rada putem Pull Request-a)

HEAD
* **Član 1 (Vođa tima):** Ime Prezime, broj indeksa
* **Član 2:** Bogdan Andjelkovic, mir10
=======
* **Član 1 (Vođa tima):** Predrag Vasev mir06/26
* **Član 2:** Bogdan Andjelkovic mir10/26
d5744be1659c0ef84454ff261c11cd533b8aa8ff
* **Član 3:** Ime Prezime, broj indeksa
* **Frontend URL (GitHub Pages):** `https://vezbe1-i-2.github.io/cai-lab1-2/`
* **Backend API URL (Render):** `https://cai-lab1-2-07tp.onrender.com`

---

## Kriterijumi za ocenjivanje (Ukupno: 20 poena)

Ocenjuje se isključivo poštovanje procesa timskog rada i uspešna automatizacija deployment-a, prema sledećoj tabeli:

| Kategorija | Šta je potrebno ispuniti za maksimalan broj poena | Poeni |
| :--- | :--- | :---: |
| **1. Organizacija i zaštita** | Projekat je u okviru GitHub organizacije, svi članovi tima su dodati kao članovi (*Members*), a `main` grana ima aktivno **Branch Protection** pravilo (obavezan Pull Request + minimum 1 odobrenje pre spajanja). | **2** |
| **2. Paralelni rad na granama** | Svi članovi tima rade isključivo na sopstvenim `feature/*` granama. Na `main` grani nema direktnih *commit*-ova (*push*-eva). | **2** |
| **3. Pull Request i Code Review** | Svaki član tima ima bar jedan spojen *Pull Request* ka `main` grani. Pre spajanja, kolega iz tima je ostavio konkretan komentar na liniju koda (*Review comment*) i dao odobrenje (*Approve*). | **3** |
| **4. Rešavanje konflikta** | U istoriji repozitorijuma vidi se da je tim namerno izazvao i uspešno rešio bar jedan **Merge conflict** na zajedničkom fajlu (`README.md`). | **3** |
| **5. PHP Backend na Render-u** | Backend servis je uspešno postavljen na Render preko Docker-a, javni URL je aktivan, `GET` vraća JSON listu, a `POST` uspešno dodaje novi zadatak. | **4** |
| **6. GitHub Actions CI/CD** | U tabu *Actions* postoji uspešno izvršen *workflow* (zelena kvačica) koji se pokrenuo automatski nakon spajanja izmena u `main` granu. | **3** |
| **7. Integrisana live aplikacija** | Javni GitHub Pages link otvara Svelte 5 aplikaciju koja bez CORS ili 404 grešaka komunicira sa Render PHP serverom u realnom vremenu. | **3** |

---

## Laboratorijska vežba 1: Timski rad u GitHub organizaciji

### Korak 1: Kreiranje organizacije i preuzimanje šablona (Vođa tima)

1. Kreirajte besplatnu **GitHub organizaciju** (npr. `tim-XX-softver`) i pozovite ostale članove tima (`Member` uloga).
2. Na stranici ovog šablon repozitorijuma kliknite na zeleno dugme **Use this template → Create a new repository**.
3. Za **Owner** izaberite vašu novu **GitHub organizaciju**, dajte repozitorijumu naziv `cai-lab1-2`, ostavite ga kao **Public** i kliknite **Create repository**.

### Korak 2: Zaštita glavne grane (Branch Protection)

1. U vašem novom repozitorijumu idite na **Settings → Branches → Add branch protection rule**.
2. Za naziv grane (*Branch name pattern*) unesite `main`.
3. Uključite opciju **Require a pull request before merging** i postavite **Require approvals: 1**.
4. Sačuvajte pravilo. Od ovog trenutka niko ne sme direktno da radi `git push` na `main`.

### Korak 3: Podela zadataka i rad na granama

Svaki član tima klonira repozitorijum organizacije i kreira svoju granu iz `main` grane:

* **Član 1 (`feature/backend-api`):** Proširuje `backend/index.php` (npr. dodaje polje `author` ili `priority` prilikom kreiranja zadatka).
* **Član 2 (`feature/frontend-ui`):** Dopunjuje `frontend/src/App.svelte` (prikaz dodatnog polja koje vraća API i unos kroz formu).
* **Član 3 (`feature/ui-style`):** Uređuje izgled aplikacije u `frontend/src/App.svelte` (CSS stilovi, brojač ukupnih zadataka).

> **Zašto koristimo prefiks `feature/` u nazivu grane?**
> Prefiks `feature/` (kao i znak `/`) **nije referenca na udaljeni server**, već standardna industrijska konvencija imenovanja grana u timskom radu. Za Git je `feature/backend-api` običan naziv grane, ali kosa crta (`/`) omogućava GitHub-u i editorima (poput VS Code-a) da grane pregledno grupišu kao foldere i da ceo tim odmah zna svrhu svake grane:
> * `feature/...` – razvoj nove funkcionalnosti (npr. `feature/backend-api`)
> * `fix/...` – ispravka greške u kodu (npr. `fix/cors-error`)
> * `ci/...` – podešavanje deployment-a i automatizacije (npr. `ci/production-url`)
> 
> *(Napomena: Pošto Git interno pravi podfolder `feature`, ne možete istovremeno imati granu pod nazivom `feature` i granu `feature/backend-api`).*
> Git server razlikuje oznaku `/` kao deo teksta u imenu grane od iste oznake `/` koja se odnosi na granu sa udaljene lokacije, jer odvojeno beleži lokalne i udaljene repozitorijume, ali treba izbegavati iste prefikse u nazivu grane kao što se zovu reference na udaljene servere, npr. u našem slučaju treba izbegavati `git add remote feature <adresa>`

*(Za lokalnu proveru pre slanja na GitHub pokrenite PHP server sa `php -S localhost:8000 -t backend` i frontend sa `cd frontend && npm install && npm run dev`).*

### Korak 4: Pull Request i Code Review

1. Kada završite izmenu, pošaljite svoju granu na GitHub (`git push -u origin <ime-grane>`).
2. Otvorite **Pull Request** ka `main` grani sa jasnim opisom šta je urađeno.
3. Drugi član tima otvara tab **Files changed**, ostavlja bar jedan komentar na konkretnu liniju koda, a nakon dogovora klikće **Approve** i **Merge pull request**.

### Korak 5: Simulacija konflikta (Merge Conflict)

1. Dva člana tima na svojim odvojenim granama menjaju **isti red** u ovom `README.md` fajlu (npr. upisuju podatke o članovima tima na vrh fajla).
2. Prvi član spaja svoj PR u `main`.
3. Drugi član povlači najnovije izmene sa `main` grane (`git pull origin main`), lokalno rešava konflikt u editoru, pravi novi *commit* i završava spajanje svog PR-a.

---

## Laboratorijska vežba 2: Automatizovani deployment (CI/CD)

### Deo A: Postavljanje PHP Backend-a na Render

1. Registrujte se na [render.com](https://render.com) koristeći GitHub nalog.
2. Kliknite **New + → Web Service** i izaberite vaš repozitorijum `cai-lab1-2` iz GitHub organizacije.
3. Popunite sledeća podešavanja:

   * **Root Directory:** `backend`
   * **Language / Runtime:** `Docker`
   * **Branch:** `main`
   * **Instance Type:** `Free`

4. Kliknite **Deploy Web Service**. Kada status postane **Live**, kopirajte dobijeni javni URL (npr. `https://onrender.com`).

### Deo B: Povezivanje i postavljanje Svelte 5 Frontend-a na GitHub Pages

1. Otvorite novu granu `ci/production-url`.
2. U fajlu `frontend/src/App.svelte` zamenite `http://localhost:8000` sa vašim novim Render URL-om (pazite da ne ostane kosa crta `/` na kraju adrese).
3. Otvorite Pull Request i spojite ga u `main` granu.
4. U podešavanjima GitHub repozitorijuma idite na **Settings → Pages** i pod *Build and deployment → Source* izaberite **GitHub Actions**.
5. Otvorite tab **Actions** u repozitorijumu i sačekajte da se *workflow* uspešno završi (zelena kvačica).
6. Na vrh ovog `README.md` fajla (putem novog Pull Request-a) upišite dobijene javne linkove aplikacije.

---

## Kako funkcioniše automatizacija? (GitHub Actions i GitHub Pages)

Pre nego što pokrenete automatizovano postavljanje frontenda, važno je da razumete šta se dešava „ispod haube“ kada spojite kod u `main` granu.

### 1. Šta su GitHub Runner i gotove akcije (`uses: actions/...`)?

U repozitorijumu ne postoje fajlovi poput `checkout@v4` ili `setup-node@v4` — to su javni, gotovi moduli koje održava sam GitHub. Kada se pokrene skripta `.github/workflows/deploy.yml`, dešava se sledeće:

1. **Podizanje privremenog servera (GitHub Runner):** GitHub u oblaku automatski pokreće potpuno čist, privremeni virtuelni računar (`runs-on: ubuntu-latest`).
2. **Preuzimanje i izvršavanje akcija:** Na tom serveru se redom preuzimaju i izvršavaju definisani koraci:
   * `actions/checkout@v4` – klonira vaš repozitorijum na privremeni server kako bi kod bio dostupan.
   * `actions/setup-node@v4` – instalira Node.js okruženje i kešira pakete koristeći fajl `frontend/package-lock.json` *(zato je obavezno da `package-lock.json` bude poslat na GitHub)*.
   * `npm ci` i `npm run build` – instalira zavisnosti i kompajlira Svelte 5 aplikaciju u statički `frontend/dist/` folder.
   * `actions/upload-pages-artifact@v3` i `actions/deploy-pages@v4` – pakuju izgrađeni `dist/` folder i objavljuju ga na javni GitHub Pages domen.

3. **Gašenje servera:** Čim se objavljivanje završi, privremeni virtuelni računar se automatski briše.

---

### 2. Obavezno podešavanje za GitHub Pages (pre prvog pokretanja akcije)

Podrazumevano, **GitHub Pages** je isključen na novim repozitorijumima (*Source* je postavljen na `None`). Da bi korak `deploy-pages` uspešno prošao bez greške, potrebno je da **vođa tima** jednom uradi sledeće:

1. Uđite u **Settings** vašeg repozitorijuma u organizaciji.
2. U levom meniju izaberite **Pages**.
3. U sekciji **Build and deployment**, pod stavkom **Source**, promenite podešavanje sa *Deploy from a branch* (`None`) na **GitHub Actions**.
4. Nakon što sačuvate ovo podešavanje, svako sledeće spajanje (*Merge*) u `main` granu koje menja `frontend/` folder automatski će pokrenuti akciju i osvežiti vaš javni sajt.

---

## Git komandna lista za studente (Cheat Sheet)

### 1. Početno preuzimanje projekta i pravljenje svoje grane

```bash
git clone https://github.com/AVMSS-TTKS-BM/cai-lab1-2.git
cd cai-lab1-2
git checkout -b feature/moj-zadatak
```

### 2. Čuvanje i slanje izmena na GitHub

```bash
git status
git add .
git commit -m "Opis šta je urađeno"
git push -u origin feature/moj-zadatak
```

### 3. Ažuriranje vaše grane najnovijim izmenama sa `main`-a

```bash
git pull origin main
```

### 4. Rešavanje Merge konflikta u terminalu

Kada `git pull origin main` prijavi konflikt u fajlu (npr. `README.md`):

1. Otvorite fajl u editoru, obrišite oznake `<<<<<<< HEAD`, `=======` i `>>>>>>> main` i ostavite ispravan tekst.
2. Sačuvajte fajl i završite spajanje:

```bash
git add README.md
git commit -m "Rešen merge konflikt u README.md"
git push
```

### 5. Povratak na `main` nakon što je vaš PR spojen (Merged)

```bash
git checkout main
git pull origin main
```

---

## Česte greške i kako ih rešiti (Troubleshooting)

1. **Aplikacija dugo učitava zadatke pri prvom otvaranju (30–50 sekundi):** Besplatan plan na Render-u automatski „uspava“ server nakon 15 minuta neaktivnosti. Sačekajte 30-ak sekundi i osvežite stranicu (F5).
2. **Dodati zadaci nestaju nakon nekog vremena na Render-u:** Besplatni web servisi koriste privremeni (*ephemeral*) fajl sistem, pa se `tasks.json` resetuje pri svakom ponovnom pokretanju servera. Važno je da upis radi tokom aktivne sesije.
3. **Greška `Blocked by CORS policy`:** Proverite da li na vrhu `backend/index.php` stoje sva tri `header("Access-Control-Allow-...")` reda pre bilo kakvog ispisa i da li u `App.svelte` nema kose crte na kraju Render URL-a.
4. **GitHub Pages prikazuje belu stranicu ili `404 Not Found`:** Proverite da li u `frontend/vite.config.js` postoji `base: './'`.
5. **GitHub Action pada na `npm ci`:** U `frontend` folderu nedostaje `package-lock.json`. Pokrenite lokalno `npm install` u `frontend` folderu i pošaljite fajl na GitHub.
6. **Greška `protected branch hook declined` pri `git push origin main`:** Zaštita `main` grane radi. Napravite novu granu (`git checkout -b ime-grane`), pošaljite nju i otvorite *Pull Request*.
7. **Render javlja `Dockerfile: no such file or directory`:** Na Render-u u **Settings → Build & Deploy** upišite `backend` u polje **Root Directory** i pokrenite *Manual Deploy*.
8. **Repozitorijum organizacije se ne vidi na Render-u:** Servis na Render-u treba da podigne vođa tima (vlasnik organizacije) ili je potrebno na GitHub-u odobriti pristup organizaciji (*Settings → Applications → Authorized OAuth Apps → Render → Grant*).
9. **Reaktivnost u Svelte 5 ne radi:** Koristite Svelte 5 sintaksu (`onsubmit={addTask}` bez dvotačke i dodelu nove vrednosti nizu `tasks = [...tasks, created]`).
10. **Konflikt u `package-lock.json`:** Ne rešavajte ga ručno; pokrenite `git checkout --theirs frontend/package-lock.json`, zatim `cd frontend && npm install`, pa `git add` i `git commit`.
