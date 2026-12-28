# PQC Tracker

A self-hosted tracker for an organization's post-quantum readiness work: which hosts, certificates and key exchanges it
has, which still need to move to post-quantum cryptography, and what each vendor has said about it. Scan scripts for
Linux and Windows send their findings into a review queue; the tracker follows remediation, sends expiry alerts and a
monthly digest, gives leadership a read only published view, and keeps an append only audit log.

People sign in with Microsoft (Entra ID) or a local account, as an Admin, Editor, Viewer or Published viewer. An Admin
gives it your organization's name, logos and accent color on the Branding tab of Settings.

## Stack

Laravel on PHP 8.5, Livewire, Filament and Tailwind, with SQLite for the data. It runs as four containers: Caddy in
front, serving HTTPS with the hybrid X25519MLKEM768 key exchange, and the app on php-fpm with its queue worker and
scheduler. The images are published on ghcr.io for amd64 and arm64.

## Install

You need a Linux server with a hostname, a certificate for it and its private key in PEM, a directory for backups
(usually a mounted network share), and a mail relay the server may send through. Work through the steps in order, as
root (`sudo -i`), from `/opt/pqc-tracker` once step 2 makes it. Each step ends with a check: do not go on until it
passes. In the examples, replace `tracker.example.org` with your hostname.

### 1. Install Docker Engine

Install Docker Engine and its Compose plugin as [Docker's guide](https://docs.docker.com/engine/install/) says for your
distribution, and `curl`.

Check:

```bash
docker version --format '{{.Server.Version}}'
docker compose version
systemctl is-enabled docker
```

The first prints 25 or later, the second `Docker Compose version v2...`, the third `enabled`.

### 2. Download the release

Pick the release from the [releases page](https://github.com/TekStacks/PQC-Tracker/releases), and set `version` to it:

```bash
version=1.0.0
mkdir -p /opt/pqc-tracker
cd /opt/pqc-tracker
base=https://raw.githubusercontent.com/TekStacks/PQC-Tracker/v$version
curl -fsSL -o compose.yaml "$base/install/compose.yaml"
curl -fsSL -o .env.example "$base/install/.env.example"
curl -fsSL -o compose.proxy.yaml "$base/deploy/compose.proxy.yaml"
cp .env.example .env
chmod 600 .env
sed -i "s/^TRACKER_VERSION=.*/TRACKER_VERSION=$version/" .env
```

Check: `ls -A` lists `.env`, `.env.example`, `compose.proxy.yaml` and `compose.yaml`, and `grep ^TRACKER_VERSION= .env`
prints your version.

### 3. Install the certificate

Put the certificate (with its chain) and the key in place. The key stays owned by root with mode 600:

```bash
install -d -m 755 /etc/pqc-tracker
install -o root -g root -m 644 tracker.crt /etc/pqc-tracker/tracker.crt
install -o root -g root -m 600 tracker.key /etc/pqc-tracker/tracker.key
```

To try the tracker out, make a test certificate instead:

```bash
install -d -m 755 /etc/pqc-tracker
openssl req -x509 -newkey rsa:2048 -nodes -days 30 -subj /CN=tracker.example.org \
    -addext subjectAltName=DNS:tracker.example.org \
    -keyout /etc/pqc-tracker/tracker.key -out /etc/pqc-tracker/tracker.crt
chmod 600 /etc/pqc-tracker/tracker.key
```

Check:

```bash
openssl x509 -in /etc/pqc-tracker/tracker.crt -noout -subject -enddate -ext subjectAltName
[ "$(openssl x509 -in /etc/pqc-tracker/tracker.crt -noout -pubkey)" = \
  "$(openssl pkey -in /etc/pqc-tracker/tracker.key -pubout)" ] && echo "key matches"
stat -c '%U %a' /etc/pqc-tracker/tracker.key
```

The first shows the hostname and a date in the future, the second prints `key matches`, the third `root 600`.

### 4. Make the backup directory

The app runs as uid 33 and must be able to write here. For a network share, mount it at boot before Docker starts,
with uid 33 as its owner (for a CIFS share, the mount options `uid=33,gid=33`). For a local directory:

```bash
mkdir -p /mnt/pqc-tracker-backups
chown 33:33 /mnt/pqc-tracker-backups
chmod 700 /mnt/pqc-tracker-backups
```

Check: `stat -c '%u %a' /mnt/pqc-tracker-backups` prints `33 700`. Step 5 checks the app can write to it.

### 5. Fill in .env

```bash
openssl rand -base64 32
```

Open `.env` (`nano .env`) and set:

- `TRACKER_HOSTNAME`: the hostname on the certificate.
- `TRACKER_CERT`, `TRACKER_KEY`: already the paths from step 3.
- `TRACKER_BACKUP_DIR`: the directory from step 4.
- `TRACKER_TIMEZONE`: your time zone, such as `Europe/Berlin`.
- `BACKUP_PASSPHRASE`: the output of `openssl rand -base64 32` above.
- `MAIL_HOST`, `MAIL_PORT`, `MAIL_FROM_ADDRESS`: the relay and the address mail is sent from.

Save, then download the images, make the app key and paste the line it prints as `APP_KEY=` in `.env`:

```bash
docker compose pull
docker compose run --rm --no-deps app php artisan key:generate --show
```

Check:

```bash
docker compose config --quiet && echo "compose ok"
grep -cE '^(APP_KEY=base64:.+|BACKUP_PASSPHRASE=.+)$' .env
docker compose run --rm --no-deps app sh -c 'touch /backups/.probe && rm /backups/.probe && echo "backups writable"'
```

They print `compose ok`, `2` and `backups writable`.

### 6. Save the passphrase and APP_KEY in a password vault

Backups do not hold `.env`. Without `BACKUP_PASSPHRASE` no backup can be opened, and without `APP_KEY` the restored
Microsoft sign-in secret cannot be read. Keep the passphrase as carefully as `APP_KEY`, and never beside the backups.

```bash
grep -E '^(APP_KEY|BACKUP_PASSPHRASE)=' .env
```

Copy both lines into the vault entry for this install, with the hostname.

Check: paste each value back from the vault when asked. Both print `match`:

```bash
read -rs -p 'APP_KEY from the vault: ' v; echo; grep -qxF "APP_KEY=$v" .env && echo match
read -rs -p 'BACKUP_PASSPHRASE from the vault: ' v; echo; grep -qxF "BACKUP_PASSPHRASE=$v" .env && echo match
```

### 7. Start the tracker

```bash
docker compose up -d --wait --wait-timeout 300
```

Check (drop `--cacert` when the server already trusts the certificate's issuer):

```bash
docker compose ps --format '{{.Service}} {{.Status}}'
curl -sS --cacert /etc/pqc-tracker/tracker.crt --resolve tracker.example.org:443:127.0.0.1 \
    -o /dev/null -w '%{http_code}\n' https://tracker.example.org/sign-in
```

The first lists app, queue, scheduler and web, each `(healthy)`. The second prints `200`.

### 8. Make the first Admin

```bash
docker compose exec app php artisan tracker:user create
```

Answer the questions: name, email, role `Admin`, and a password of at least 12 characters, twice.

Check: it prints `Created <email> as Admin.` Sign in at `https://tracker.example.org/sign-in` with that email and
password: the tracker asks for a new password, then opens. Settings is under Admin in the menu.

### 9. Make a scan token

Signed in as the Admin, open `https://tracker.example.org/scan-tokens`. Under New token, fill in Name (the scan
machine) and Expires on, then press Create token and Copy token. Save the token in the vault: it is shown once.

Check, on the scan machine (paste the token when asked):

```bash
read -rs TRACKER_TOKEN
curl -sS -o /dev/null -w '%{http_code}\n' -X POST -H @<(printf 'Authorization: Bearer %s\n' "$TRACKER_TOKEN") \
    -H 'Accept: application/json' -H 'Content-Type: application/json' --data '[]' \
    https://tracker.example.org/api/findings
```

It prints `422`: the token is accepted and the empty batch is refused. `401` means the token is wrong. The scan
scripts, downloaded from the tracker's import page, upload with this token.

### 10. Take the first backup

```bash
docker compose exec app php artisan tracker:backup
```

Check: it prints `Wrote /backups/tracker-<date>-<time>.bak.`, and `ls -l /mnt/pqc-tracker-backups` lists that file.

## Microsoft sign-in

In the Entra admin center (https://entra.microsoft.com):

1. Entra ID > App registrations > New registration. Name: `PQC Tracker`. Supported account types: Single tenant only.
   Press Register. Copy the Application (client) ID from Overview.
2. In the app: Manage > Authentication > Redirect URI configuration > Add Redirect URI > Web. Redirect URI:
   `https://tracker.example.org/sign-in/microsoft/callback`. Press Configure.
3. In the app: Certificates & secrets > Client secrets > New client secret. Enter a description and an expiry (at most
   24 months), press Add, and copy the Value at once: it is never shown again.
4. In the tracker, open Settings and enter the Issuer URL (`https://login.microsoftonline.com/<tenant id>/v2.0`), the
   client id and the secret value, then press Save and Test.
5. Open My account, press Link Microsoft and sign in with Microsoft.

Check: Settings shows Test passed, and after signing out you can sign in with Microsoft. Everyone else links the same
way from My account. If Microsoft sign-in is ever the only way in and stops working,
`docker compose exec app php artisan tracker:sso --allow-local` turns passwords back on.

## Behind a proxy

When a web server on the same machine already holds ports 80 and 443, it terminates TLS and the tracker answers plain
HTTP on a loopback port. Do the install steps with these changes:

- Step 1: `docker compose version` must print 2.24.4 or later.
- Step 3: the proxy reads the certificate. The tracker does not need it.
- Step 5: uncomment `COMPOSE_FILE` and `TRACKER_PROXY_PORT` in `.env`. Pick another port when
  `ss -tln | grep ':8081 '` prints a line.
- Before step 7, point the proxy at `http://127.0.0.1:8081`, passing the `Host` header, `X-Forwarded-For` and
  `X-Forwarded-Proto https`, and allowing request bodies up to 25 MB.

Check: step 7's checks pass, and `docker compose ps web --format '{{.Ports}}'` shows `127.0.0.1:8081->80/tcp`. The key
exchange people get is then the proxy's: the hybrid post-quantum group needs a proxy built on OpenSSL 3.5 or later.

## Backup

The scheduler takes a backup every night at 02:00 into `TRACKER_BACKUP_DIR` and keeps 30 days. Each one holds the
database, the stored files and the keys, encrypted with `BACKUP_PASSPHRASE`. A failed backup emails the active Admins.
To take one now:

```bash
cd /opt/pqc-tracker
docker compose exec app php artisan tracker:backup
```

Check: it prints `Wrote /backups/tracker-<date>-<time>.bak.`, and `ls -l` on the backup directory lists that file.

## Restore

On a new server, first do install steps 1 to 5 and step 7, with `APP_KEY` and `BACKUP_PASSPHRASE` taken from the vault
instead of new ones. On the same server, start from here. Then:

```bash
cd /opt/pqc-tracker
ls /mnt/pqc-tracker-backups
docker compose exec app php artisan tracker:restore tracker-20270101-020000.bak
docker compose up -d --wait --wait-timeout 300 --force-recreate
```

Name the backup to restore from the list, and answer `yes` when asked. Recreating the containers runs any migrations a
backup from an older release still needs.

Check: the restore prints `Restored tracker-<date>-<time>.bak.`, and
`docker compose ps --format '{{.Service}} {{.Status}}'` shows all four `(healthy)`. Sign in with an account from the
backup: its data is there, and the audit log shows the restore. A wrong passphrase or a damaged file prints the error
and `Nothing was restored.`, and changes nothing.

## Upgrade

Read the new release's notes in [CHANGELOG.md](CHANGELOG.md) first. Set `version` to the new release, then download its
files over the old ones. `.env` and the data stay:

```bash
version=1.1.0
cd /opt/pqc-tracker
base=https://raw.githubusercontent.com/TekStacks/PQC-Tracker/v$version
curl -fsSL -o compose.yaml "$base/install/compose.yaml"
curl -fsSL -o .env.example "$base/install/.env.example"
curl -fsSL -o compose.proxy.yaml "$base/deploy/compose.proxy.yaml"
sed -i "s/^TRACKER_VERSION=.*/TRACKER_VERSION=$version/" .env
diff <(grep -o '^[A-Z_]*=' .env.example) <(grep -o '^[A-Z_]*=' .env)
```

A line starting with `<` is a new setting: add it to `.env` from `.env.example`. A line starting with `>` is one of
yours: leave it. Then:

```bash
docker compose pull
docker compose up -d --wait --wait-timeout 300
```

The app backs up before it runs new migrations. When that backup fails, it stops without migrating and mails the
Admins: `docker compose logs app | tail -20` shows why. Fix it (usually the backup directory) and run the `up` command
again.

Check: `docker compose ps --format '{{.Service}} {{.Status}}'` shows all four `(healthy)`, and
`docker compose exec app tracker ready` prints `No pending migrations`.

## Help and security

- Bugs and feature requests: GitHub issues on [TekStacks/PQC-Tracker](https://github.com/TekStacks/PQC-Tracker/issues).
- Security problems: report them privately, as [SECURITY.md](SECURITY.md) says.
- Contributing: [CONTRIBUTING.md](CONTRIBUTING.md) covers bug reports, pull requests and the contributor license
  agreement.

## License

GNU Affero General Public License, version 3 or later, copyright Lithium Holdings, LLC, except the theme files
[LICENSE](LICENSE) lists: they are built from Cruip's Mosaic template and are under Cruip's license, not the AGPL. If
you run a modified PQC Tracker for other people, the license asks you to offer them its source.
