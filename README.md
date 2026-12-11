# Proyecto Login

Sistema completo de autenticación de usuarios (Registro, Login y Logout) desarrollado en PHP 8 + MySQL 8.0.

## Alumno
- **Nombre:** Mateo Salvador
- **Apellido:** Mendez
- **Materia:** Analisis de Sistemas
- **Año de cursada:** 2026

## Commit
`Mateo Salvador Mendez version uno del proyecto login`

## Descripción
Sistema de autenticación desarrollado como trabajo práctico para la materia Analisis de Sistemas (año 2026). Incluye:
- Página de inicio con formulario de inicio de sesión (usuario y contraseña obligatorios).
- Enlace al formulario de registro de nuevos usuarios.
- Registro con nombre, apellido, correo electrónico, contraseña y confirmación de contraseña.
- Validación de campos vacíos desde HTML (`required`) y desde JavaScript.
- Verificación de coincidencia de contraseñas en el registro mediante JavaScript.
- Almacenamiento de usuarios en base de datos relacional MySQL 8.0 (motor InnoDB, codificación utf8mb4).
- Hoja de estilo CSS propia, moderna y responsive (sin frameworks externos).
- Archivo JavaScript para validación de formularios y envío mediante Fetch API.
- Backend en PHP 8 con PDO y consultas preparadas (prevención de SQL Injection).
- Hash seguro de contraseñas con `password_hash()` (Argon2id preferido, Bcrypt como alternativa).
- Protección de rutas privadas (dashboard), sesiones seguras, protección CSRF y cabeceras de seguridad HTTP.

## Tecnologías utilizadas
- **Backend:** PHP 8.2.12 con PDO (pdo_mysql) exclusivamente para operaciones de base de datos.
- **Base de datos:** MySQL Server 8.0.46 (InnoDB, utf8mb4).
- **Frontend:** HTML5 semántico, CSS3 moderno (Flexbox y Grid), JavaScript Vanilla (Fetch API, async/await).
- **Servidor:** Apache (XAMPP) o servidor embebido de PHP.

## Estructura del proyecto
```
login_app/
├── app/
│   ├── bootstrap.php
│   ├── Controllers/AuthController.php
│   ├── Middleware/AuthMiddleware.php
│   ├── Models/User.php
│   ├── Services/AuthService.php
│   ├── Services/CsrfService.php
│   ├── Helpers/SecurityHelper.php
│   ├── Helpers/ResponseHelper.php
│   ├── View.php
│   └── views/auth/{login,register,dashboard}.php
├── database/
│   ├── schema.sql
│   └── seed.sql
├── public/
│   ├── index.php
│   ├── login.php
│   ├── register.php
│   ├── dashboard.php
│   └── logout.php
│   └── assets/{css,js}
├── storage/logs/
├── tests/
├── .env.example
├── .env
├── .gitignore
└── README.md
```

## Instalación y ejecución

### 1. Base de datos
La aplicación está configurada para conectarse a MySQL 8.0 en `127.0.0.1:3307` (instancia dedicada de desarrollo).
Crear la base de datos y tablas:

```bash
mysql --port=3307 -u root login_app < database/schema.sql
```

Ajustar credenciales en `.env` si es necesario.

### 2. Servidor
Desde la carpeta del proyecto:

```bash
php -S localhost:8000 -t public
```

Luego abrir en el navegador: `http://localhost:8000`

Si se usa Apache (XAMPP), configurar el document root en la carpeta `public/`.

### 3. Usuario de prueba
Ejecutar el seed para crear un usuario de prueba:

```bash
php tests/seed.php
```

Credenciales de prueba:
- Correo: `demo@example.com`
- Contraseña: `DemoPass123!`
- Nombre: Demo
- Apellido: Usuario

## Funcionalidades
1. Registro de usuarios con nombre, apellido, correo y contraseña (con confirmación).
2. Inicio de sesión con usuario y contraseña.
3. Cierre de sesión.
4. Validación de correo electrónico y comprobación de correos duplicados.
5. Validación de contraseña (mínimo 8 caracteres).
6. Hash seguro de contraseñas (nunca se almacena en texto plano).
7. Persistencia de sesiones seguras (HttpOnly, SameSite=Lax, regeneración de ID).
8. Protección de rutas privadas (dashboard).
9. Redirecciones según estado de autenticación.
10. Mensajes de éxito y error.
11. Diseño responsive y moderno (CSS propio, sin Bootstrap, Tailwind, React, Vue ni jQuery).
12. Protección contra envíos duplicados de formularios.
13. Protección CSRF, prevención de SQL Injection y XSS.
14. Rate limiting contra ataques de fuerza bruta.
15. Cabeceras de seguridad HTTP.

## Pruebas
```bash
php tests/functional_test.php
```
