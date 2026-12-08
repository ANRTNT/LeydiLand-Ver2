FROM php:8.3-cli

WORKDIR /app
COPY . .

RUN chmod -R 777 storage assets/images/uploads

EXPOSE 10000
CMD ["sh", "-c", "php -S 0.0.0.0:${PORT:-10000} index.php"]
