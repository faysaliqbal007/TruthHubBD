#!/usr/bin/env bash
# Prepares a fresh Ubuntu 24.04 VM (1 GB RAM) for TruthHubBD. Safe to run again.
# Usage: sudo bash setup-server.sh your-name.region.cloudapp.azure.com
set -euo pipefail

DOMAIN="${1:-}"
[[ $EUID -eq 0 ]] || { echo "Run with sudo."; exit 1; }
[[ "$DOMAIN" =~ ^[a-z0-9.-]+\.[a-z]+$ ]] || { echo "Usage: sudo bash setup-server.sh <domain>"; exit 1; }
DEPLOY_USER="${SUDO_USER:-azureuser}"
APP=/var/www/truthhub
PHP=8.4
export DEBIAN_FRONTEND=noninteractive
step() { printf '\n=== %s ===\n' "$1"; }

step "Swap (4 GB) and timezone"
if ! swapon --show | grep -q /swapfile; then
  fallocate -l 4G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
  grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi
printf 'vm.swappiness=100\nvm.page-cluster=0\n' > /etc/sysctl.d/90-truthhub.conf && sysctl -q --system
timedatectl set-timezone Asia/Dhaka

step "Packages"
apt-get update -q && apt-get upgrade -yq
apt-get install -yq software-properties-common acl ufw curl unattended-upgrades
add-apt-repository -y ppa:ondrej/php && apt-get update -q
apt-get install -yq nginx mysql-server certbot python3-certbot-nginx clamav clamav-freshclam \
  php$PHP-{fpm,cli,mysql,mbstring,bcmath,intl,gd,zip,xml,curl}

step "Compressed swap in memory (a virus scan took 126 seconds without it, about 45 with it)"
modprobe zram 2>/dev/null || { apt-get install -yq linux-modules-extra-azure "linux-modules-extra-$(uname -r)" >/dev/null 2>&1 || true; modprobe zram; }
cat > /usr/local/sbin/truthhub-zram <<'Z'
#!/bin/sh
# Compressed swap in memory, used before the swap file on disk.
set -e
modprobe zram
grep -q '^/dev/zram0' /proc/swaps && exit 0
echo 1 > /sys/block/zram0/reset
echo zstd > /sys/block/zram0/comp_algorithm
echo 1200M > /sys/block/zram0/disksize
echo 500M > /sys/block/zram0/mem_limit
mkswap /dev/zram0 >/dev/null
swapon -p 100 /dev/zram0
Z
chmod 755 /usr/local/sbin/truthhub-zram
cat > /etc/systemd/system/truthhub-zram.service <<'U'
[Unit]
Description=Compressed swap for TruthHubBD
[Service]
Type=oneshot
RemainAfterExit=yes
ExecStart=/usr/local/sbin/truthhub-zram
[Install]
WantedBy=multi-user.target
U
systemctl daemon-reload && systemctl enable --now truthhub-zram

step "Firewall and SSH (keys only)"
ufw allow 22/tcp && ufw allow 80/tcp && ufw allow 443/tcp && ufw --force enable
echo 'PasswordAuthentication no' > /etc/ssh/sshd_config.d/10-truthhub.conf && systemctl reload ssh

step "MySQL tuned for 1 GB RAM"
cat > /etc/mysql/mysql.conf.d/zz-truthhub.cnf <<'CNF'
[mysqld]
bind-address = 127.0.0.1
mysqlx = 0
performance_schema = OFF
innodb_buffer_pool_size = 128M
innodb_log_buffer_size = 8M
max_connections = 30
table_open_cache = 400
disable_log_bin
CNF
# If memory runs out, the kernel should stop the scanner, not the database.
mkdir -p /etc/systemd/system/mysql.service.d
printf '[Service]\nOOMScoreAdjust=-700\n' > /etc/systemd/system/mysql.service.d/oom.conf
systemctl daemon-reload && systemctl restart mysql

step "PHP-FPM"
cat > /etc/php/$PHP/fpm/conf.d/90-truthhub.ini <<'INI'
upload_max_filesize = 15M
post_max_size = 40M
max_file_uploads = 20
memory_limit = 192M
max_execution_time = 300
expose_php = Off
opcache.memory_consumption = 64
INI
POOL=/etc/php/$PHP/fpm/pool.d/www.conf
sed -i -E 's/^pm = .*/pm = ondemand/; s/^pm.max_children = .*/pm.max_children = 4/; s/^;?pm.process_idle_timeout = .*/pm.process_idle_timeout = 20s/; s/^;?pm.max_requests = .*/pm.max_requests = 300/' "$POOL"
systemctl restart php$PHP-fpm

step "Malware scanner"
# One scan at a time; loading the signatures takes about 1 GB, so it leans on swap.
cat > /usr/local/bin/truthhub-scan <<'SCAN'
#!/bin/sh
echo 800 > /proc/self/oom_score_adj
exec /usr/bin/flock --wait 120 --conflict-exit-code 2 --no-fork /tmp/truthhub-scan.lock \
  /usr/bin/nice -n 5 /usr/bin/clamscan --max-filesize=15M --max-scansize=60M "$@"
SCAN
chmod 755 /usr/local/bin/truthhub-scan
sed -i '/^TestDatabases/d' /etc/clamav/freshclam.conf && echo 'TestDatabases no' >> /etc/clamav/freshclam.conf
systemctl stop clamav-freshclam && freshclam || echo "freshclam will retry in the background"
systemctl enable --now clamav-freshclam

step "Application folders, database and .env"
mkdir -p $APP/{storage/app/{public,private},storage/framework/{cache/data,sessions,views},storage/logs,bootstrap/cache,public/uploads/{businesses,avatars,advertisements}}
if [[ ! -f $APP/.env ]]; then
  DB_PASS=$(openssl rand -hex 20)
  mysql -e "CREATE DATABASE IF NOT EXISTS truthhub_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
    CREATE USER IF NOT EXISTS 'truthhub'@'127.0.0.1'; ALTER USER 'truthhub'@'127.0.0.1' IDENTIFIED BY '$DB_PASS';
    CREATE USER IF NOT EXISTS 'truthhub'@'localhost'; ALTER USER 'truthhub'@'localhost' IDENTIFIED BY '$DB_PASS';
    GRANT ALL ON truthhub_db.* TO 'truthhub'@'127.0.0.1'; GRANT ALL ON truthhub_db.* TO 'truthhub'@'localhost';"
  cat > $APP/.env <<ENV
APP_NAME=TruthHubBD
APP_ENV=production
APP_KEY=base64:$(openssl rand -base64 32)
APP_DEBUG=false
APP_URL=https://$DOMAIN
FRONTEND_URL=https://$DOMAIN
LOG_CHANNEL=single
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=truthhub_db
DB_USERNAME=truthhub
DB_PASSWORD=$DB_PASS

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
SANCTUM_STATEFUL_DOMAINS=$DOMAIN
CACHE_STORE=database
QUEUE_CONNECTION=database
STAFF_MFA_REQUIRED=true

CLAMAV_BINARY=/usr/local/bin/truthhub-scan
CLAMAV_TIMEOUT=240

# Fill these in: sudo nano $APP/.env
MAIL_MAILER=log
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_ENCRYPTION=tls
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
MAIL_FROM_NAME=TruthHubBD
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI=https://$DOMAIN/auth/google/callback

# Set to true only if you want the labelled fictional demo content on this site
ALLOW_DEMO_CONTENT=false
ENV
fi
chown -R "$DEPLOY_USER":www-data $APP && chmod 640 $APP/.env
for d in storage bootstrap/cache public/uploads; do
  setfacl -R -m u:www-data:rwX,u:"$DEPLOY_USER":rwX -m d:u:www-data:rwX,d:u:"$DEPLOY_USER":rwX $APP/$d
done

step "Nginx"
# Keep an existing site file: certbot writes the HTTPS settings into it.
if [[ ! -f /etc/nginx/sites-available/truthhub ]]; then
cat > /etc/nginx/sites-available/truthhub <<NGINX
server {
    listen 80;
    listen [::]:80;
    server_name $DOMAIN;
    root $APP/public;
    index index.php;
    client_max_body_size 40M;
    server_tokens off;
    add_header X-Content-Type-Options nosniff always;
    add_header X-Frame-Options SAMEORIGIN always;
    add_header Referrer-Policy strict-origin-when-cross-origin always;
    gzip on;
    gzip_types text/css application/javascript application/json image/svg+xml;

    # User files are only ever sent as files, never run.
    location ^~ /uploads/ { try_files \$uri =404; }
    location ^~ /storage/ { try_files \$uri =404; }
    location ^~ /app/assets/ { try_files \$uri =404; expires 30d; }

    location / { try_files \$uri /index.php?\$query_string; }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME \$document_root/index.php;
        fastcgi_pass unix:/run/php/php$PHP-fpm.sock;
        # The first upload scan can be slow on 1 GB of RAM.
        fastcgi_read_timeout 300;
    }
    location ~ \.php\$ { return 404; }
    location ~ /\.(?!well-known) { return 404; }
}
NGINX
fi
ln -sfn /etc/nginx/sites-available/truthhub /etc/nginx/sites-enabled/truthhub
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx

step "Queue worker, scheduler and nightly backup"
cat > /etc/systemd/system/truthhub-worker.service <<UNIT
[Unit]
Description=TruthHubBD queue worker
After=mysql.service
ConditionPathExists=$APP/artisan

[Service]
User=www-data
WorkingDirectory=$APP
ExecStart=/usr/bin/php$PHP artisan queue:work database --queue=case-alerts,default --sleep=5 --tries=3 --max-time=3600 --memory=96
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
UNIT
systemctl daemon-reload && systemctl enable truthhub-worker
[[ -f $APP/artisan ]] && systemctl restart truthhub-worker
echo "* * * * * www-data cd $APP && [ -f artisan ] && php artisan schedule:run >> /dev/null 2>&1" > /etc/cron.d/truthhub
install -d -m 700 /var/backups/truthhub
cat > /etc/cron.daily/truthhub-backup <<'BACKUP'
#!/bin/bash
set -euo pipefail
cd /var/backups/truthhub
mysqldump --single-transaction --no-tablespaces truthhub_db | gzip > "db-$(date +%F).sql.gz"
tar -czf "files-$(date +%F).tar.gz" -C /var/www/truthhub storage/app public/uploads
find . -type f -mtime +7 -delete
BACKUP
chmod 755 /etc/cron.daily/truthhub-backup

step "Scanner speed test"
echo "clean test file" > /tmp/scan-test.txt
START=$(date +%s)
if sudo -u www-data /usr/local/bin/truthhub-scan --no-summary --fail-if-cvd-older-than=7 --alert-exceeds-max=yes /tmp/scan-test.txt; then
  echo "Scan finished in $(( $(date +%s) - START )) seconds. Uploads will take about this long."
else
  echo "SCAN FAILED: uploads will be refused until this works. Try: sudo freshclam"
fi
rm -f /tmp/scan-test.txt
free -h
echo; echo "Server ready. Next: run the GitHub deployment, then: sudo certbot --nginx -d $DOMAIN --redirect"
