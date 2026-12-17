#!/bin/sh
P="${PORT:-10000}"
sed -i "s/Listen 80/Listen $P/" /etc/apache2/ports.conf
sed -i "s/:80>/:$P>/" /etc/apache2/sites-available/000-default.conf
mkdir -p /var/data && chown -R www-data:www-data /var/data
exec apache2-foreground
