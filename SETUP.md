# Haarlem Plan - website

This folder is the complete website for **haarlemplan.nl**. Upload its contents
to your STRATO webspace and the whole site is protected by one login.

## What is inside

```
haarlemplan-website/
  index.html                  homepage (hub with links to all apps)
  .htaccess                   password protection + HTTPS + blocks dotfiles
  .htpasswd                   your login credentials (username + encrypted password)
  admin/index.php             page to change your username/password in the browser
  assets/logo.svg             the Haarlem Plan logo
  assets/favicon.svg          favicon
  css/styles.css              shared styling (green + orange theme)
  apps/expense-hub/           placeholder for the Expense Hub app
  apps/travel-itinerary/      placeholder for the Travel Itinerary app
```

## First-time login

- Username: `robert`
- Password: (provided separately - not stored in this repository on purpose;
  this repo is public. Check your own notes or the chat where the site was
  set up.)

Change these as soon as the site is live: log in, then go to
`https://haarlemplan.nl/admin/`, set your own username/password and press
**Save new credentials**. After saving, close your browser completely and
reopen the site, because browsers remember the old login until they are
fully closed.

## How to upload (FileZilla, one-time setup)

1. Download FileZilla (free): https://filezilla-project.org
2. In the STRATO klantenlogin, create/find your SFTP access
   (Settings -> Security, or the FTP/SFTP section). Use:
   - Server: `sftp.haarlemplan.nl` (or the server name STRATO shows)
   - Port: `22`, Protocol: `SFTP`
   - Username/password: your STRATO master password
3. Connect and open the website folder on the server. It is usually called
   `htdocs` (the path looks like `/.../www.haarlemplan.nl/htdocs`).
4. Copy **everything inside this folder** (not the folder itself) into that
   `htdocs` directory. Make sure the dotfiles `.htaccess` and `.htpasswd`
   are uploaded too (FileZilla: Server menu -> Force showing hidden files).
5. Open `https://haarlemplan.nl` in your browser. You should be asked for
   the username and password before anything is shown.

## One setting in the STRATO klantenlogin

In the klantenlogin, turn on **"SSL afdwingen"** (force SSL) and activate the
free SSL certificate for haarlemplan.nl. This encrypts your password in
transit. (The .htaccess also tries to force HTTPS; if you ever see a redirect
loop, the klantenlogin setting is the reliable one and the block can be
removed from .htaccess.)

## Troubleshooting

- **Error 500 or no login prompt:** the `AuthUserFile` path in `.htaccess`
  does not match your server. Fix: rename `.htaccess` to `.htaccess.off` via
  FileZilla, open the site (it is now unprotected - do this quickly), open
  `/admin/` and read `DOCUMENT_ROOT` in the Diagnostics box. Rename the file
  back to `.htaccess` and set `AuthUserFile` to
  `<DOCUMENT_ROOT>/.htpasswd`.
- **Changed password but old one still works:** browsers cache basic-auth
  logins. Close the browser completely (all windows) and reopen.
- **PHP error on /admin/:** your package may not run PHP. The site and login
  still work without it; change credentials by replacing `.htpasswd`
  (ask me and I generate a new one).

## Adding a new app later

1. Create a new folder under `apps/`, for example `apps/personnel-planning/`
   with an `index.html` inside.
2. Add a card to the homepage: copy one of the `<a class="app-card">...`
   blocks in `index.html` and change the link, icon, name and description.
3. Change the status text `Coming soon` to `Live` (and its CSS class from
   `app-status soon` to `app-status live`) when the app is ready.

Everything inside `htdocs` is protected by the login automatically - keep all
private files below the root `.htaccess`.
