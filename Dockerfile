FROM php:8.5.13-cli

RUN docker-php-ext-install pdo_mysql

WORKDIR /app

EXPOSE 8000

CMD ["php", "-S", "0.0.0.0:8000", "-t", "public"]