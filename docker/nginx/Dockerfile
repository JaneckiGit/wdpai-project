FROM nginx:stable-alpine

# Laboratorium 12 (Security Bingo E1): certyfikat self-signed dla localhost powstaje przy budowie obrazu, więc klucz
# prywatny nie trafia do repozytorium. subjectAltName jest potrzebny, bo Chrome nie uznaje certyfikatu z samym CN.
RUN apk add --no-cache openssl \
    && mkdir -p /etc/nginx/certs \
    && openssl req -x509 -nodes -newkey rsa:2048 -days 365 \
        -subj "/CN=localhost" \
        -addext "subjectAltName=DNS:localhost,IP:127.0.0.1" \
        -keyout /etc/nginx/certs/localhost.key \
        -out /etc/nginx/certs/localhost.crt

# Szablon zamiast gotowego default.conf: obraz nginx przy starcie wstawia do niego APP_HTTPS_PORT z docker-compose
# i zapisuje wynik jako /etc/nginx/conf.d/default.conf.
COPY docker/nginx/nginx.conf /etc/nginx/templates/default.conf.template
WORKDIR /app
