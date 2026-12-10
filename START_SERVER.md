# How to Start the Website Server

Follow these simple steps to start the server for the SDAO Management System website.

---

### Step 1: Open PowerShell

---

### Step 2: Navigate to the Project Directory (`cd`)

```powershell
cd "C:\Users\penei\OneDrive - National University\Documents\Capstone Prototype\sdao-system"
```

---

### Step 3: Start the PHP Server

Since PHP is installed via **Laragon**, use the full path to `php.exe`:

```powershell
C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe artisan serve
```

*Or if you want to use the `php` shortcut in your current terminal session, run this first:*
```powershell
$env:Path += ";C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64"
php artisan serve
```

---

### Step 4: Open the Website in Your Browser

Once the terminal displays:
```text
INFO  Server running on [http://127.0.0.1:8000].
```

Open your browser and navigate to:
👉 **[http://127.0.0.1:8000](http://127.0.0.1:8000)**

---

## ⚡ Quick Copy-Paste Command (1 Line)

Copy and paste this into PowerShell:

```powershell
cd "C:\Users\penei\OneDrive - National University\Documents\Capstone Prototype\sdao-system"; C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe artisan serve
```

> **To Stop the Server:** Press `Ctrl + C` in your terminal window.
