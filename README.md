1. Preparar el equipo.  Instale Git, PHP 8.3 o compatible con el proyecto, Composer 2, PostgreSQL 16 y Node.js 22.12 o una versión posterior compatible con Vite. Habilite pdo_pgsql en PHP. En pgAdmin cree una base vacía llamada maquinaria_db y asigne un usuario con permisos para crear tablas y las extensiones btree_gist y pg_trgm.

2. Descargar e instalar el backend.  Abra PowerShell en la carpeta donde desea guardar el proyecto. En una instalación nueva ejecute estas líneas por orden.

```dotenv
git clone https://github.com/Geyson2005/proyecto-maquinaria.git
cd proyecto-maquinaria\backend
composer install
composer check-platform-reqs
Copy-Item .env.example .env
```

4. Configurar Laravel.  Edite backend/.env. Sustituya los valores entre ángulos y active las líneas de PostgreSQL. Utilice el mismo nombre de host en el navegador y en la configuración de sesión.

```dotenv
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=maquinaria_db
DB_USERNAME=<usuario de PostgreSQL>
DB_PASSWORD=<contraseña de PostgreSQL>
CORS_ALLOWED_ORIGINS=http://127.0.0.1:5173
SANCTUM_STATEFUL_DOMAINS=127.0.0.1:5173
SEED_ADMIN_EMAIL=<correo del administrador>
SEED_ADMIN_PASSWORD=<contraseña inicial>
```
6. Inicializar y levantar la API.  Desde backend ejecute los comandos siguientes. El administrador inicial utiliza el correo y la contraseña del paso anterior. Mantenga la terminal del servidor abierta.

```dotenv
php artisan key:generate
php artisan migrate
php artisan db:seed --class=AdministradorUsuarioSeeder
php artisan storage:link
php artisan serve --host=127.0.0.1 --port=8000
```

Instalación de la interfaz y comprobación

7. Preparar React.  Abra otra terminal en la raíz del proyecto. Entre a frontend, ejecute npm ci y cree el archivo frontend/.env con las dos direcciones siguientes.

```dotenv
VITE_API_URL=http://127.0.0.1:8000/api
VITE_BACKEND_URL=http://127.0.0.1:8000
```

8. Abrir el sistema.  En frontend ejecute npm run dev. Visite http://127.0.0.1:8000/api/salud y compruebe que estado vale ok. Después abra http://127.0.0.1:5173/iniciar-sesion e ingrese con la cuenta creada. Compruebe que el menú abre Equipos. Una instalación vacía puede mostrar la lista sin registros.

9. Habilitar Atención con Botpress.  Si se utiliza el chat, añada VITE_BOTPRESS_BOT_ID con el identificador público del bot al archivo frontend/.env y reinicie Vite. Ofrezca a Botpress una dirección HTTPS que llegue a la API. Para una demostración local puede usar un túnel y mantenerlo abierto mientras dure la prueba.
Desde backend ejecute php artisan asistente:emitir-token. Guarde el valor mostrado como credencial privada en Botpress y configure la autenticación Bearer de sus herramientas. Una nueva emisión sustituye al token anterior. Configure la consulta de categorías, la disponibilidad por fechas y el registro de la solicitud confirmada. Publique la configuración y abra /atencion. Compruebe una categoría del inventario y verifique que una solicitud confirmada aparezca en el módulo Solicitudes.
