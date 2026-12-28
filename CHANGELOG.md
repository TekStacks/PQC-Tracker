# Changelog

What changed in each release of PQC Tracker, newest first, in sections named Added, Changed, Fixed, Removed and
Security.

## v1.0.0

The first public release.

### Added

- A certificate and crypto inventory of hosts, ports, certificates, key exchanges and vendors, with CSV import and
  export in the layout of a blank workbook you can download.
- Scan scripts for Linux and Windows that send their findings to the tracker with a scan token, into a review queue.
- Remediation tracking and vendor post-quantum questionnaires.
- Expiry alerts, a monthly digest for stakeholders, and a read only published view for leadership.
- Sign in with Microsoft (Entra ID) or a local account, with Admin, Editor, Viewer and Published viewer roles, and
  users invited by email.
- An append only audit log of every change.
- Branding: your organization's name, logos, accent color and mail signature.
- A daily check for a newer release, shown to Admins, which can be switched off.
- Nightly encrypted backups, a backup before every upgrade's migrations, and restore.
- Published images for amd64 and arm64 on ghcr.io, and a compose file to run them.
