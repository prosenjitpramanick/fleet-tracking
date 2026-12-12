FROM nginx:1.27-alpine

RUN apk add --no-cache bind-tools curl openssl \
    && rm -f /etc/nginx/conf.d/default.conf

COPY nginx/nginx.conf /etc/nginx/nginx.conf
COPY nginx/refresh-upstreams.sh /usr/local/bin/refresh-upstreams.sh
COPY nginx/entrypoint.sh /entrypoint.sh
COPY ssl/ /etc/nginx/ssl/

RUN chmod +x /usr/local/bin/refresh-upstreams.sh /entrypoint.sh

EXPOSE 80 443

ENTRYPOINT ["/entrypoint.sh"]
