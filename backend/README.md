# Sistema de gestión de inventario y alquiler de maquinaria

Monorepo con `frontend/` (React + TypeScript + Vite + Tailwind CSS) y `backend/` (Laravel + PostgreSQL + Sanctum).

## Requisitos

PHP >= 8.2 (con `pdo_pgsql`), Composer 2, Node >= 20.19, PostgreSQL >= 14, Git.

## Instalación en otro entorno

```bash
# Backend
cd backend
composer install
cp .env.example .env
php artisan key:generate
# Crear las bases maquinaria_db y maquinaria_test y ajustar DB_* en .env
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000

# Frontend
cd ../frontend
npm install
cp .env.example .env
npm run dev
```

## Verificación

- API: `curl http://127.0.0.1:8000/api/health`
- Frontend: http://127.0.0.1:5173
- Pruebas backend: `cd backend && php artisan test`
- Calidad: `./vendor/bin/pint --test`, `npm run lint`, `npm run build`

## Seguridad

Nunca versionar `.env`. Los secretos solo van en variables de entorno.

## Calidad con SonarQube

Se incorporará cuando exista código suficiente que analizar. Se añadirá un `sonar-project.properties` en la raíz.
