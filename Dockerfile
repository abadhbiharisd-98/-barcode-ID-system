FROM php:8.2-apache

# Install system dependencies for GD and Zip PHP extensions
RUN apt-get update && apt-get install -y --no-install-recommends \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    zlib1g-dev \
    unzip \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) mysqli pdo_mysql gd zip \
    && rm -rf /var/lib/apt/lists/*

# Enable Apache modules required for routing and reverse-proxy header handling
RUN a2enmod rewrite headers

# Configure PHP for production stability on PHP 8.2
RUN { \
    echo "output_buffering = 4096"; \
    echo "display_errors = Off"; \
    echo "log_errors = On"; \
    echo "error_reporting = E_ALL & ~E_DEPRECATED & ~E_NOTICE"; \
    echo "session.cookie_httponly = 1"; \
    echo "session.use_strict_mode = 1"; \
    echo "upload_max_filesize = 16M"; \
    echo "post_max_size = 16M"; \
} > /usr/local/etc/php/conf.d/app-production.ini

WORKDIR /var/www/html

# Copy application source
COPY . /var/www/html/

# Copy and normalize Apache startup script
COPY start.sh /usr/local/bin/start.sh
RUN sed -i 's/\r$//' /usr/local/bin/start.sh \
    && chmod +x /usr/local/bin/start.sh \
    && mkdir -p /var/www/html/tracking/tracking/assets/uploads \
    && chown -R www-data:www-data /var/www/html/tracking/tracking/assets/uploads

EXPOSE 10000

CMD ["/usr/local/bin/start.sh"]
