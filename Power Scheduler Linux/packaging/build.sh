#!/usr/bin/env bash
# Made with Open Code (AI) for the world
set -euo pipefail
umask 022

HERE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
PROJECT="$(cd "$HERE/.." && pwd)"
PKG="power-scheduler"
VERSION="1.1.0"
RELEASE="1"
FINAL_OUT="$PROJECT/packages"
WORK="$(mktemp -d /tmp/power-scheduler-package.XXXXXX)"
OUT="$WORK/out"
STAGE="$WORK/root"
BSDTAR="${BSDTAR:-}"
RPMBUILD="${RPMBUILD:-}"

cleanup() {
    rm -rf "$WORK"
}
trap cleanup EXIT

die() {
    printf 'build: %s\n' "$*" >&2
    exit 1
}

need() {
    command -v "$1" >/dev/null 2>&1 || die "missing build tool: $1"
}

need dpkg-deb
need gzip
need php
need sha256sum
need tar

if [ -z "$BSDTAR" ]; then
    BSDTAR="$(command -v bsdtar || true)"
fi
[ -n "$BSDTAR" ] && [ -x "$BSDTAR" ] || die "missing build tool: bsdtar (set BSDTAR=/path/to/bsdtar)"

if [ -z "$RPMBUILD" ]; then
    RPMBUILD="$(command -v rpmbuild || true)"
fi
[ -n "$RPMBUILD" ] && [ -x "$RPMBUILD" ] || die "missing build tool: rpmbuild (set RPMBUILD=/path/to/rpmbuild)"

install -d -m 0755 "$OUT"

build_stage() {
    install -d -m 0755 "$STAGE/opt/power-scheduler"
    install -d -m 0755 "$STAGE/usr/lib/systemd/system"
    install -d -m 0755 "$STAGE/usr/share/power-scheduler/defaults"
    install -d -m 0755 "$STAGE/usr/share/doc/power-scheduler"
    install -d -m 0755 "$STAGE/usr/share/licenses/power-scheduler"
    install -d -m 0755 "$STAGE/etc/power-scheduler"
    install -d -m 0700 "$STAGE/var/lib/power-scheduler"

    cp -a "$PROJECT/Power Scheduler" "$STAGE/opt/power-scheduler/"
    cp -a "$PROJECT/systemdata" "$STAGE/opt/power-scheduler/"
    cp -a "$PROJECT/project_infos" "$STAGE/opt/power-scheduler/"
    install -m 0755 "$PROJECT/start-server.sh" "$STAGE/opt/power-scheduler/start-server.sh"
    install -m 0644 "$PROJECT/router.php" "$STAGE/opt/power-scheduler/router.php"
    install -m 0644 "$PROJECT/index.html" "$STAGE/opt/power-scheduler/index.html"

    rm -f "$STAGE/opt/power-scheduler/Power Scheduler/settings/php-auth-config.php"
    rm -f "$STAGE/opt/power-scheduler/Power Scheduler/settings/server-config.php"
    rm -f "$STAGE/opt/power-scheduler/Power Scheduler/settings/translation-config.php"
    rm -rf "$STAGE/opt/power-scheduler/data"

    ln -s /etc/power-scheduler/php-auth-config.php "$STAGE/opt/power-scheduler/Power Scheduler/settings/php-auth-config.php"
    ln -s /etc/power-scheduler/server-config.php "$STAGE/opt/power-scheduler/Power Scheduler/settings/server-config.php"
    ln -s /etc/power-scheduler/translation-config.php "$STAGE/opt/power-scheduler/Power Scheduler/settings/translation-config.php"
    ln -s /var/lib/power-scheduler "$STAGE/opt/power-scheduler/data"

    install -m 0644 "$HERE/defaults/php-auth-config.php" "$STAGE/usr/share/power-scheduler/defaults/php-auth-config.php"
    install -m 0644 "$HERE/defaults/server-config.php" "$STAGE/usr/share/power-scheduler/defaults/server-config.php"
    install -m 0644 "$HERE/defaults/translation-config.php" "$STAGE/usr/share/power-scheduler/defaults/translation-config.php"
    install -m 0644 "$HERE/defaults/data.htaccess" "$STAGE/usr/share/power-scheduler/defaults/data.htaccess"
    install -m 0755 "$HERE/package-common.sh" "$STAGE/usr/share/power-scheduler/package-common.sh"
    install -m 0644 "$PROJECT/systemd/power-scheduler.service" "$STAGE/usr/lib/systemd/system/power-scheduler.service"
    install -m 0644 "$PROJECT/project_infos/README.md" "$STAGE/usr/share/doc/power-scheduler/README.md"
    install -m 0644 "$PROJECT/project_infos/LICENSE" "$STAGE/usr/share/licenses/power-scheduler/LICENSE"

    cat > "$STAGE/usr/share/doc/power-scheduler/copyright" <<'EOF'
Power Scheduler
===============

Copyright: Open Code (AI) and @FriendlyHacker

This project is released into the public domain under CC0 1.0 Universal.
There are no copyright reservations. See LICENSE for the full text.
EOF

    find "$STAGE" -type d -exec chmod 0755 {} +
    find "$STAGE/opt/power-scheduler" -type f -exec chmod 0644 {} +
    chmod 0755 "$STAGE/opt/power-scheduler/start-server.sh"
    chmod 0700 "$STAGE/var/lib/power-scheduler"
    chmod 0600 "$STAGE/usr/share/power-scheduler/defaults/php-auth-config.php"
    chmod 0600 "$STAGE/usr/share/power-scheduler/defaults/server-config.php"
    chmod 0600 "$STAGE/usr/share/power-scheduler/defaults/translation-config.php"
    chmod 0644 "$STAGE/usr/share/power-scheduler/defaults/data.htaccess"
}

build_deb() {
    local distro="$1"
    local output="$2"
    local root="$WORK/deb-$distro"
    local installed_size

    rm -rf "$root"
    cp -a "$STAGE" "$root"
    install -d -m 0755 "$root/DEBIAN"
    installed_size="$(du -sk "$root" | awk '{print $1}')"

    cat > "$root/DEBIAN/control" <<EOF
Package: $PKG
Version: $VERSION-$RELEASE
Section: admin
Priority: optional
Architecture: all
Maintainer: Open Code (AI) <noreply@localhost>
Installed-Size: $installed_size
Depends: php-cli (>= 7.4), php-curl, ca-certificates, systemd
Homepage: https://opencode.ai
X-Package-Distro: $distro
Description: Scheduled reboot and shutdown web UI
 Power Scheduler provides a small web interface for one-time and weekly
 reboot or shutdown schedules. It starts a PHP web server and a background
 scheduler as a root systemd service. Configuration is stored in
 /etc/power-scheduler and private data in /var/lib/power-scheduler.
EOF

    install -m 0755 "$HERE/debian/preinst" "$root/DEBIAN/preinst"
    install -m 0755 "$HERE/debian/postinst" "$root/DEBIAN/postinst"
    install -m 0755 "$HERE/debian/prerm" "$root/DEBIAN/prerm"
    install -m 0755 "$HERE/debian/postrm" "$root/DEBIAN/postrm"

    (
        cd "$root"
        find . -type f ! -path './DEBIAN/*' -printf '%P\0' | sort -z | xargs -0 md5sum > DEBIAN/md5sums
    )

    dpkg-deb --build -Zxz --root-owner-group "$root" "$OUT/$output" >/dev/null
}

build_rpm() {
    local top="$WORK/rpm"
    local built

    install -d -m 0755 "$top/BUILD" "$top/BUILDROOT" "$top/RPMS" "$top/SOURCES" "$top/SPECS" "$top/SRPMS" "$top/rpmdb"
    install -m 0644 "$HERE/rpm/power-scheduler.spec" "$top/SPECS/power-scheduler.spec"
    tar --sort=name --mtime='2026-11-01 00:00:00 UTC' --owner=0 --group=0 --numeric-owner \
        -czf "$top/SOURCES/power-scheduler-root.tar.gz" -C "$WORK" root

    "$RPMBUILD" -bb \
        --dbpath "$top/rpmdb" \
        --define "_dbpath $top/rpmdb" \
        --define "_dbpath_rebuild $top/rpmdb" \
        --define "_topdir $top" \
        --define "_builddir $top/BUILD" \
        --define "_buildrootdir $top/BUILDROOT" \
        "$top/SPECS/power-scheduler.spec"

    built="$(find "$top/RPMS" -type f -name '*.rpm' -print -quit)"
    [ -n "$built" ] || die "rpmbuild produced no package"
    cp "$built" "$OUT/Power_Scheduler_Fedora.rpm"
}

build_arch() {
    local arch="$WORK/arch"
    local installed_size
    local builddate

    rm -rf "$arch"
    cp -a "$STAGE" "$arch"
    installed_size="$(find "$arch" -type f -printf '%s\n' | awk '{s+=$1} END {print s+0}')"
    builddate="$(date +%s)"

    cat > "$arch/.PKGINFO" <<EOF
# Generated by build.sh
pkgname = $PKG
pkgbase = $PKG
xdata = pkgtype=pkg
pkgver = $VERSION-$RELEASE
pkgdesc = Scheduled reboot and shutdown web UI
url = https://opencode.ai
builddate = $builddate
packager = Open Code (AI) <noreply@localhost>
size = $installed_size
arch = any
license = CC0-1.0
depend = php
depend = ca-certificates
depend = systemd
EOF

    cat > "$arch/.BUILDINFO" <<EOF
format = 2
pkgname = $PKG
pkgbase = $PKG
pkgver = $VERSION-$RELEASE
pkgarch = any
packager = Open Code (AI) <noreply@localhost>
builddate = $builddate
builddir = /build
startdir = /startdir
buildtool = manual
buildtoolver = 1
buildenv = !distcc
buildenv = color
options = !strip
options = !debug
EOF

    install -m 0644 "$HERE/arch.INSTALL" "$arch/.INSTALL"
    chmod 0644 "$arch/.PKGINFO" "$arch/.BUILDINFO"

    "$BSDTAR" -cf - --format=mtree \
        --uid 0 --gid 0 --uname root --gname root \
        --options='!all,use-set,type,uid,gid,mode,time,size,sha256,link' \
        -C "$arch" . | grep -v '^\. ' | gzip -n > "$WORK/arch.MTREE"
    install -m 0644 "$WORK/arch.MTREE" "$arch/.MTREE"

    "$BSDTAR" --uid 0 --gid 0 --uname root --gname root --format=pax --zstd \
        -cf "$OUT/Power_Scheduler_Arch.pkg.tar.zst" -C "$arch" .
}

write_package_docs() {
    install -m 0644 "$HERE/packages-README.md" "$OUT/README.md"
    install -m 0644 "$PROJECT/project_infos/LICENSE" "$OUT/LICENSE"
    (
        cd "$OUT"
        sha256sum "Power_Scheduler_Debian.deb" "Power_Scheduler_Ubuntu.deb" \
            "Power_Scheduler_Fedora.rpm" "Power_Scheduler_Arch.pkg.tar.zst" > SHA256SUMS
    )
}

build_stage
build_deb debian "Power_Scheduler_Debian.deb"
build_deb ubuntu "Power_Scheduler_Ubuntu.deb"
build_rpm
build_arch
write_package_docs

rm -rf "$FINAL_OUT"
cp -a "$OUT" "$FINAL_OUT"

printf 'Built packages in %s\n' "$FINAL_OUT"
ls -lh "$FINAL_OUT"
