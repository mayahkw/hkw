#!/bin/sh
set -eu

repo_root=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd -P)
kettle_resources="/Applications/Kettle Code.app/Contents/Resources"
apache_root="$kettle_resources/apache"
httpd="$apache_root/bin/httpd"
mkcert="$kettle_resources/mkcert"
kettle_ca="$HOME/.kettle/certs"
php_socket="$HOME/.kettle/run/php85.sock"
runtime="$repo_root/storage/app/private/hkw-oidc-localhost"
config="$runtime/httpd.conf"

case "${1:-start}" in
    stop)
        if [ -f "$runtime/httpd.pid" ]; then
            "$httpd" -f "$config" -k stop
        fi
        exit 0
        ;;
    start) ;;
    *) printf '%s\n' 'Usage: sh infra/kettle-oidc-local.sh [start|stop]' >&2; exit 2 ;;
esac

if [ ! -x "$httpd" ] || [ ! -x "$mkcert" ] || [ ! -S "$php_socket" ] ||
    [ ! -f "$kettle_ca/rootCA.pem" ] || [ ! -f "$kettle_ca/rootCA-key.pem" ]; then
    printf '%s\n' 'Start Kettle Code with PHP 8.5 and enable HTTPS for hkw.test first.' >&2
    exit 1
fi

umask 077
mkdir -p "$runtime"

if [ ! -s "$runtime/server.pem" ] || [ ! -s "$runtime/server-key.pem" ] ||
    ! /usr/bin/openssl x509 -in "$runtime/server.pem" -checkend 86400 -noout >/dev/null 2>&1; then
    CAROOT="$kettle_ca" "$mkcert" -cert-file "$runtime/server.pem" -key-file "$runtime/server-key.pem" localhost
fi

cat > "$config" <<HKW_APACHE
ServerRoot "$apache_root"
ServerName localhost
PidFile "$runtime/httpd.pid"
ErrorLog "$runtime/error.log"

LoadModule mpm_event_module "$apache_root/modules/mod_mpm_event.so"
LoadModule unixd_module "$apache_root/modules/mod_unixd.so"
LoadModule authz_core_module "$apache_root/modules/mod_authz_core.so"
LoadModule authz_host_module "$apache_root/modules/mod_authz_host.so"
LoadModule env_module "$apache_root/modules/mod_env.so"
LoadModule mime_module "$apache_root/modules/mod_mime.so"
LoadModule dir_module "$apache_root/modules/mod_dir.so"
LoadModule headers_module "$apache_root/modules/mod_headers.so"
LoadModule rewrite_module "$apache_root/modules/mod_rewrite.so"
LoadModule proxy_module "$apache_root/modules/mod_proxy.so"
LoadModule proxy_fcgi_module "$apache_root/modules/mod_proxy_fcgi.so"
LoadModule ssl_module "$apache_root/modules/mod_ssl.so"

Listen 127.0.0.1:8443 https
Listen [::1]:8443 https
TypesConfig "$apache_root/conf/mime.types"
DirectoryIndex index.php
SSLProtocol all -SSLv3 -TLSv1 -TLSv1.1
SSLEngine on
SSLCertificateFile "$runtime/server.pem"
SSLCertificateKeyFile "$runtime/server-key.pem"

DocumentRoot "$repo_root/public"
<Directory />
    AllowOverride None
    Require all denied
</Directory>
<Directory "$repo_root/public">
    Options FollowSymLinks
    AllowOverride All
    Require local
    <FilesMatch "\.php$">
        SetHandler "proxy:unix:$php_socket|fcgi://localhost"
    </FilesMatch>
</Directory>
HKW_APACHE

"$httpd" -f "$config" -t
"$httpd" -f "$config" -k start
printf '%s\n' 'HKW OIDC: https://localhost:8443/login'
