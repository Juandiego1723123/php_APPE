# APPE Platform

Plataforma web en PHP para gestionar el aprendizaje/practica de un curso: autenticacion de usuarios, temas, videos, quizzes y seguimiento de historial y perfil.

## Funcionalidades

- Autenticacion de usuarios (`auth/`)
- Dashboard principal (`dashboard/`)
- Temas de contenido (`temas/`) y videos (`videos/`)
- Quizzes con resultados (`quiz/`)
- Historial de actividad (`historial/`) y perfil de usuario (`profile/`)

## Stack

- PHP
- MySQL (esquema en `appe.sql`)
- CSS y JavaScript para el frontend

## Estructura

```
php_APPE/
├── auth/
├── config/
├── css/
├── dashboard/
├── historial/
├── includes/
├── js/
├── profile/
├── quiz/
├── temas/
├── videos/
├── appe.sql
└── index.php
```

## Como correrlo

1. Crea la base de datos importando `appe.sql` en MySQL.
2. Configura la conexion a la base de datos en `config/`.
3. Sirve el proyecto con PHP (por ejemplo `php -S localhost:8000`) o con un stack tipo XAMPP/WAMP.

Version desplegada: [php-appe.vercel.app](https://php-appe.vercel.app)
