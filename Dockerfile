FROM php:8.3-apache
COPY . /var/www/html/
RUN chmod +x /var/www/html/start.sh
ENV DB_PATH=/var/data/keys.sqlite
CMD ["/var/www/html/start.sh"]
