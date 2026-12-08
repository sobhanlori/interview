FROM webdevops/php-nginx:8.4

WORKDIR /app

# Set Laravel's public directory as the Nginx document root
ENV WEB_DOCUMENT_ROOT=/app/public

# Install additional PHP extensions if needed
RUN docker-php-ext-install pdo_mysql

# Copy application files
COPY . /app

# Set permissions
RUN chown -R application:application /app/storage /app/bootstrap/cache
