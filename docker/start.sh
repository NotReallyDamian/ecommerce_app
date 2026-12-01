#!/bin/sh
node /var/www/html/mailer-service/server.js &
exec apache2-foreground