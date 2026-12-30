# TABUUK School Management System

PHP 8 + MySQL (XAMPP). Primary & secondary school: Grade 1–12.

## Sida loo kiciyo
1. Folder-ka `tabuuk` geli `C:\xampp\htdocs\`.
2. XAMPP Control Panel: Start **Apache** iyo **MySQL**.
3. Fur http://localhost/phpmyadmin > **Import** > dooro `database/tabuuk_school.sql` > Go.
4. Fur http://localhost/tabuuk/

Haddii MySQL password leeyahay, beddel `config.php`.

> Folder-kii hore ha ku dul qorin: marka hore magac kale u bixi ama meel kale dhig.
> Import-ka labaad wuxuu tirtiraa xogta database-ka `tabuuk_school` oo dib ayuu u dhisaa.
> Database-kaagii hore (`school_management`) lama taabanayo.

## Accounts-ka tijaabada (password-ka dhammaan: `Tabuuk#2026`)
| Role | Username |
|---|---|
| Admin | `admin` |
| Accountant | `accountant` |
| Teacher | `teacher01` … `teacher42` |
| Student | `STU-2026-0001` … `STU-2026-0500` |
| Parent | `parent001` … |

**Beddel passwords-ka ka hor intaadan online gelin.**

## Qaab-dhismeedka
```
tabuuk/
├── index.php     bilowga (halkan ayaa wax walba ka furma)
├── config.php    database-ka + macluumaadka dugsiga (bogga hore)
├── pages/        bog kasta hal fayl (students.., fees, attendance)
├── includes/     code-ka la wadaago (login, database, layout)
├── assets/       css, js, sawirro
└── database/     tabuuk_school.sql (hal mar import garee)

```

## Sida ay u shaqeyso
- **Arday cusub:** Students > Add new. Buuxi ardayga iyo aabaha ama hooyada. Username iyo password
  labadaba si otomaatig ah ayaa loo sameeyaa, hal mar ayaana la tusaa (daabac).
  Walaalaha: isla magaca iyo telefoonka waalidka geli, isla account-kii ayaa lagu xiraa.
- **Macallin:** Teachers > Add new. Username (teacher43...) iyo password otomaatig ah.
- **Codsi online ah:** arday wuxuu buuxiyaa "Apply" > Admin > User accounts > Approve.
- **Password la illaaway:** Admin > User accounts > New password.

## Imtixaanka iyo natiijada
- **Maaddooyinka:** Grade 1-8 = 8 maaddo, Grade 9-12 = 12 maaddo.
- **4 imtixaan sannadkii**, wadartoodu maaddo kasta = 100: Monthly 1 (20), Midterm (30), Monthly 2 (10), Final (40).
  Qaybinta waxaad ka beddeshaa bogga **Exams** (marka hore hoos u dhig mid, kadibna kor u qaad kan kale).
- **Xogta tijaabada:** arday walba wuxuu leeyahay 4-ta imtixaan maaddo kasta (waa xog mala-awaal ah).
- **Results & ranking > By class:** fasal fasal, maaddo kasta, total, average, grade, kaalinta fasalka iyo dugsiga.
- **Compare classes:** celceliska fasal kasta, ugu sarreeyaha, ugu hooseeyaha, inta gudubtay (admin).
- **Whole school ranking:** ardayda dugsiga oo dhan sida ay u kala horreeyaan (admin).
- **Arday arday:** guji magaca ardayga ama Report cards.
- Kaalintu waxay ku xisaaban tahay **average %** (ma aha total), maadaama fasallada maaddooyinkoodu kala duwan yihiin.
  Ardayga maaddo ka maqan tahay "incomplete" ayuu noqdaa, kaalinna ma helo.

## Amniga
password_hash, prepared statements, CSRF, XSS escaping, session 5 daqiiqo, remember-me,
quful 5 khalad kadib, rukhsado role iyo saf kasta.
Column kasta waxaa laga hubiyaa browser-ka, PHP-ga iyo database-ka (NOT NULL + CHECK). `.htaccess` wuxuu u baahan yahay Apache.

## Tirtiridda
- Ardayga: attendance, marks, invoice iyo payments-kiisa ayaa la tirtiraa (bog xaqiijin ayaa ka horreeya).
- Macallinka: dooro macallin kale oo fasalladiisa qaata.
- Fasal arday leh, waalid ilmo leh iyo sannadka hadda lama tirtiro ilaa marka hore la wareejiyo.

## Waxa aan ku jirin
Email/SMS dirid, lacag bixin online ah (EVC/Zaad API), maktabad, gaadiid, mushahar.
