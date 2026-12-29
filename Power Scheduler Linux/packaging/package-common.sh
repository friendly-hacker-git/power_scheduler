# Made with Open Code (AI) for the world
# Shared post-install and service helpers for all system packages.

PS_APP="/opt/power-scheduler"
PS_ETC="/etc/power-scheduler"
PS_VAR="/var/lib/power-scheduler"
PS_DEFAULTS="/usr/share/power-scheduler/defaults"
PS_SETTINGS="$PS_APP/Power Scheduler/settings"
PS_LOGIN_FILE="$PS_ETC/php-auth-config.php"
PS_PASSWORD_MARKER="$PS_VAR/.password-initialized"

ps_msg() {
    printf 'Power Scheduler: %s\n' "$*"
}

ps_warn() {
    printf 'Power Scheduler: WARNING: %s\n' "$*" >&2
}

ps_stop_service() {
    systemctl stop power-scheduler.service >/dev/null 2>&1 || true
}

ps_disable_service() {
    systemctl disable power-scheduler.service >/dev/null 2>&1 || true
}

ps_seed_files() {
    install -d -m 0755 "$PS_ETC" "$PS_DEFAULTS" "$PS_VAR" || return 1
    chmod 0700 "$PS_VAR" || return 1

    for file in php-auth-config.php server-config.php translation-config.php; do
        if [ ! -e "$PS_ETC/$file" ]; then
            install -m 0600 "$PS_DEFAULTS/$file" "$PS_ETC/$file" || return 1
        fi
        chown root:root "$PS_ETC/$file" || return 1
        chmod 0600 "$PS_ETC/$file" || return 1
    done

    if [ ! -e "$PS_VAR/.htaccess" ]; then
        install -m 0644 "$PS_DEFAULTS/data.htaccess" "$PS_VAR/.htaccess" || return 1
    fi

    if [ -e "$PS_APP/data" ] && [ ! -L "$PS_APP/data" ]; then
        cp -a "$PS_APP/data/." "$PS_VAR/" || return 1
        rm -rf "$PS_APP/data" || return 1
    fi
    ln -sfn "$PS_VAR" "$PS_APP/data" || return 1

    ln -sfn "$PS_ETC/php-auth-config.php" "$PS_SETTINGS/php-auth-config.php" || return 1
    ln -sfn "$PS_ETC/server-config.php" "$PS_SETTINGS/server-config.php" || return 1
    ln -sfn "$PS_ETC/translation-config.php" "$PS_SETTINGS/translation-config.php" || return 1

    chown -R root:root "$PS_ETC" "$PS_VAR" || return 1
    chmod 0700 "$PS_VAR" || return 1
    return 0
}

ps_initialize_password() {
    # Standard login (workspace standard since 2026-11-10): admin / admin.
    # No random password is generated - it is impractical after GUI installs.
    if [ -e "$PS_PASSWORD_MARKER" ]; then
        return 0
    fi

    : > "$PS_PASSWORD_MARKER" || return 1
    chown root:root "$PS_PASSWORD_MARKER" || return 1
    chmod 0600 "$PS_PASSWORD_MARKER" || return 1

    if grep -q "'admin' => 'admin'" "$PS_LOGIN_FILE" 2>/dev/null; then
        ps_msg "Initial login: admin / admin - change it in Settings, Users tab."
    else
        ps_msg "Existing login and settings were kept."
    fi
    return 0
}

ps_start_service() {
    if [ ! -d /run/systemd/system ]; then
        ps_warn "systemd is not running. Start power-scheduler.service manually."
        return 0
    fi

    systemctl daemon-reload >/dev/null 2>&1 || true
    if ! systemctl enable power-scheduler.service >/dev/null 2>&1; then
        ps_warn "Could not enable power-scheduler.service."
    fi

    if systemctl restart power-scheduler.service; then
        ps_msg "Service enabled and started."
    else
        ps_warn "Service could not be started. Check: journalctl -u power-scheduler"
    fi
    return 0
}

ps_print_summary() {
    port="$(php -r '
        $SERVER_PORT = 8085;
        if (is_file($argv[1])) { include $argv[1]; }
        echo (int) $SERVER_PORT;
    ' "$PS_ETC/server-config.php" 2>/dev/null)" || port=8085
    [ -n "$port" ] || port=8085

    ps_msg "Configuration: $PS_ETC"
    ps_msg "Data: $PS_VAR"
    ps_msg "Standard login: admin / admin (change it in Settings, Users tab)."
    ps_msg "Open: http://<server-ip>:$port/"
}

ps_after_install() {
    if ! ps_seed_files; then
        ps_warn "Could not prepare configuration and data folders."
        return 0
    fi
    if ! ps_initialize_password; then
        ps_warn "Could not initialize the admin password. Check $PS_LOGIN_FILE."
    fi
    ps_start_service
    ps_print_summary
    return 0
}
