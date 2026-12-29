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
| Teacher | `teacher01` … `teacher36` |
| Student | `STU-2026-0001` … `STU-2026-0500` |
| Parent | `parent001` … |

**Beddel passwords-ka ka hor intaadan online gelin.**

## Qaab-dhismeedka
```
tabuuk/
├── index.php     bilowga (halkan ayaa wax walba ka furma)
├── config.php    database-ka: magaca, user, password
├── pages/        bog kasta hal fayl (students.., fees, attendance)
├── includes/     code-ka la wadaago (login, database, layout)
├── assets/       css, js, sawirro
├── database/     tabuuk_school.sql (hal mar import garee)
├── uploads/      sawirrada la soo geliyo
└── storage/      reset password links
```

## Sida ay u shaqeyso
- **Diiwaangelin:** arday/waalid wuu is diiwaangeliyaa → Admin > User accounts > Approve (ardayga fasal u dooro;
  waalidka waxaa lagu xiraa admission no-ga ilmaha, marka hore hubi inuu runtii waalidkiisa yahay).
- **Macallin:** attendance iyo marks (fasalladiisa oo keliya).
- **Accountant:** invoice (hal arday ama fasal dhan), lacag qabasho, rasiid.
- **Arday/Waalid:** timetable, attendance, report card, fees.
- **Sannad cusub:** Academic years > Add, kadib "Promote students / change current year".
- **Password la illaaway:** link-ga wuxuu ku qormaa `storage/reset_links.log` (localhost email ma diro),
  ama Admin ayaa password cusub u qora.

## Amniga
password_hash, prepared statements, CSRF, XSS escaping, session 5 daqiiqo, remember-me,
quful 5 khalad kadib, rukhsado role iyo saf kasta, activity log.
`.htaccess` wuxuu u baahan yahay Apache (XAMPP caadi ahaan waa shaqeeyaa).

## Waxa aan ku jirin
Email/SMS dirid, lacag bixin online ah (EVC/Zaad API), maktabad, gaadiid, mushahar.
