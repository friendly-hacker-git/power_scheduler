Made with Open Code (AI) for the world

# Power Scheduler – system packages

Choose **one** package for your distribution. Debian and Ubuntu use the same
package format, but the two files are labelled separately so the download is
clear.

| System | Package file |
| ------ | ------------ |
| Debian | `Power_Scheduler_Debian.deb` |
| Ubuntu | `Power_Scheduler_Ubuntu.deb` |
| Fedora | `Power_Scheduler_Fedora.rpm` |
| Arch Linux | `Power_Scheduler_Arch.pkg.tar.zst` |

The packages install the application to `/opt/power-scheduler`, the systemd
unit to `/usr/lib/systemd/system`, configuration to `/etc/power-scheduler` and
private data to `/var/lib/power-scheduler`. They require PHP CLI, the PHP curl
extension, CA certificates and systemd. The package manager installs these
dependencies if they are available in the configured repositories.

## Install

Debian:

```bash
sudo apt install "./Power_Scheduler_Debian.deb"
```

Ubuntu:

```bash
sudo apt install "./Power_Scheduler_Ubuntu.deb"
```

Fedora:

```bash
sudo dnf install "./Power_Scheduler_Fedora.rpm"
```

Arch Linux:

```bash
sudo pacman -U "Power_Scheduler_Arch.pkg.tar.zst"
```

The package starts and enables `power-scheduler.service` automatically. Open:

```text
http://<server-ip>:8085/
```

Log in as `admin` with the password `admin` (standard login, workspace
standard since 2026-11-10 - no random passwords). Change that password
immediately in **Settings → Users**.

## Service

```bash
systemctl status power-scheduler
systemctl restart power-scheduler
journalctl -u power-scheduler -f
```

The default port is **8085**. It can be changed in **Settings → Server**. Allow
TCP port 8085 in the firewall if a firewall is active.

## Update

Install the newer package over the old one with the same command. Configuration,
users, password and schedule data are kept.

## Uninstall

Debian / Ubuntu:

```bash
sudo apt remove power-scheduler
```

`sudo apt purge power-scheduler` additionally removes `/etc/power-scheduler`,
`/var/lib/power-scheduler` and the initial password file.

Fedora:

```bash
sudo dnf remove power-scheduler
```

Arch Linux:

```bash
sudo pacman -R power-scheduler
```

On Fedora and Arch the configuration and data folders are kept on purpose.
Remove them manually only if they are no longer needed:

```bash
sudo rm -rf /etc/power-scheduler /var/lib/power-scheduler
sudo rm -f /root/power-scheduler-initial-password.txt
```

## Checksums

```bash
sha256sum -c SHA256SUMS
```

## License

Released under CC0 1.0 Universal. See `LICENSE` in this folder.
