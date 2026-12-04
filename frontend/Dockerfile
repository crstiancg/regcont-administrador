# Estándar muni (Quasar PWA + nginx) para Dokploy · RegCont
# Build path en Dokploy: frontend/   ·   Dockerfile: Dockerfile
#
# Las VITE_APP_* se hornean en el build: en Dokploy van en "Build-time
# Arguments" (o en un .env dentro del contexto). Una ARG vacía no pisa al .env.

# Etapa de construcción
FROM node:22-alpine AS builder
WORKDIR /app

ARG VITE_APP_API_URL
ARG VITE_APP_CLIENT_ID
ARG VITE_APP_SECRET
ARG VITE_APP_URL_PUBLICA

COPY package.json package-lock.json ./
COPY src-pwa/package.json src-pwa/package-lock.json ./src-pwa/
RUN npm ci --ignore-scripts && (cd src-pwa && npm ci)

COPY . .
RUN for v in VITE_APP_API_URL VITE_APP_CLIENT_ID VITE_APP_SECRET VITE_APP_URL_PUBLICA; do \
      eval "val=\${$v}"; [ -z "$val" ] && unset "$v"; \
    done; \
    npx quasar prepare --silent && npx quasar build -m pwa

# Etapa de producción
FROM nginx:alpine
# Elimina la página de bienvenida por defecto
RUN rm -rf /usr/share/nginx/html/*
# Copia los archivos construidos del builder
COPY --from=builder /app/dist/pwa /usr/share/nginx/html
# Redirección para rutas tipo SPA + caché correcta de la PWA
COPY ./nginx/default.conf /etc/nginx/conf.d/default.conf
EXPOSE 80
