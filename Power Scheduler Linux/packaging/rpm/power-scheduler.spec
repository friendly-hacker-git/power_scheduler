# Made with Open Code (AI) for the world
Name:           power-scheduler
Version:        1.1.0
Release:        1
Summary:        Web UI for scheduled reboot and shutdown
License:        CC0-1.0
URL:            https://opencode.ai
BuildArch:      noarch
Source0:        power-scheduler-root.tar.gz

Requires:       php-cli >= 7.4
Requires:       php-curl
Requires:       ca-certificates
Requires:       systemd

%description
Power Scheduler is a small web application for scheduled reboot and shutdown.
It runs a PHP web server and a background scheduler as a root systemd service.
The web interface is protected by a login. Configuration lives in
/etc/power-scheduler, private data in /var/lib/power-scheduler.

%prep
rm -rf %{_builddir}/payload
mkdir -p %{_builddir}/payload
tar -xzf %{SOURCE0} -C %{_builddir}/payload

%install
rm -rf %{buildroot}
mkdir -p %{buildroot}
cp -a %{_builddir}/payload/root/. %{buildroot}/

%pre
# Made with Open Code (AI) for the world
set -e
PS_APP="/opt/power-scheduler"
PS_ETC="/etc/power-scheduler"
PS_VAR="/var/lib/power-scheduler"

systemctl stop power-scheduler.service >/dev/null 2>&1 || true
install -d -m 0755 "$PS_ETC"

if [ -d "$PS_APP/Power Scheduler/settings" ]; then
    for file in php-auth-config.php server-config.php translation-config.php; do
        src="$PS_APP/Power Scheduler/settings/$file"
        if [ -f "$src" ] && [ ! -L "$src" ]; then
            if [ ! -e "$PS_ETC/$file" ]; then
                cp -a "$src" "$PS_ETC/$file"
            fi
            rm -f "$src"
        fi
    done
fi

if [ -d "$PS_APP/data" ] && [ ! -L "$PS_APP/data" ]; then
    install -d -m 0700 "$PS_VAR"
    cp -a "$PS_APP/data/." "$PS_VAR/"
    rm -rf "$PS_APP/data"
fi

%post
# Made with Open Code (AI) for the world
if [ -r /usr/share/power-scheduler/package-common.sh ]; then
    . /usr/share/power-scheduler/package-common.sh
    ps_after_install
else
    echo "Power Scheduler: WARNING: package helper is missing." >&2
fi
exit 0

%preun
# Made with Open Code (AI) for the world
systemctl stop power-scheduler.service >/dev/null 2>&1 || true
if [ "$1" -eq 0 ]; then
    systemctl disable power-scheduler.service >/dev/null 2>&1 || true
fi
exit 0

%postun
# Made with Open Code (AI) for the world
systemctl daemon-reload >/dev/null 2>&1 || true
exit 0

%files
%defattr(-,root,root,-)
%dir /opt/power-scheduler
/opt/power-scheduler/*
%dir /etc/power-scheduler
%attr(0700,root,root) %dir /var/lib/power-scheduler
/usr/lib/systemd/system/power-scheduler.service
/usr/share/power-scheduler/package-common.sh
/usr/share/power-scheduler/defaults/php-auth-config.php
/usr/share/power-scheduler/defaults/server-config.php
/usr/share/power-scheduler/defaults/translation-config.php
/usr/share/power-scheduler/defaults/data.htaccess
%doc /usr/share/doc/power-scheduler/README.md
%doc /usr/share/doc/power-scheduler/copyright
%license /usr/share/licenses/power-scheduler/LICENSE
