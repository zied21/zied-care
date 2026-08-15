# Zied Care

Zied Care is a PHP dental clinic management app. It includes portals for patients, dentists, and admins.

## Requirements

- Windows
- XAMPP installed at `C:\xampp`
- PHP available at `C:\xampp\php\php.exe`

The app uses SQLite, so you do not need to create a MySQL database manually. The database file is created automatically at:

```text
storage/sbitar.sqlite
```

## How To Launch The App

### Easy Method

1. Open the project folder:

```text
C:\Users\zied\Desktop\php\projet-php-2026
```

2. Double-click:

```text
start-project.bat
```

3. Open this link in your browser:

```text
http://127.0.0.1:8000
```

Keep the terminal window open while using the app. To stop the app, press `Ctrl+C` in the terminal.

### Manual Method

Open PowerShell or Command Prompt and run:

```powershell
cd C:\Users\zied\Desktop\php\projet-php-2026
C:\xampp\php\php.exe -S 127.0.0.1:8000 -t .
```

Then open:

```text
http://127.0.0.1:8000
```

## Demo Users In The Database

These users are created automatically when the app starts:

| Role | Email | Username | Password |
| --- | --- | --- | --- |
| Admin | `admin@example.com` | `admin` | `admin123` |
| Dentist | `dentist@example.com` | `dentist` | `dentist123` |
| Patient | `patient@example.com` | `patient` | `patient123` |

## How To Use The App

1. Launch the app and open `http://127.0.0.1:8000`.
2. Choose a portal: Patient, Dentist, or Admin.
3. Log in using one of the demo accounts above.
4. Use the dashboards to manage appointments, profiles, medicines, dental sessions, payments, certificates, and teeth records.

## Notes

- The local SQLite database is ignored by Git, so each computer creates its own database.
- If the browser says "connection refused", make sure the PHP server terminal is still open.
- If port `8000` is already used, change the command to another port, for example:

```powershell
C:\xampp\php\php.exe -S 127.0.0.1:8080 -t .
```

Then open:

```text
http://127.0.0.1:8080
```
