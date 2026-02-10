# 🏘️ Directorio Vecinal de Economía Circular

Una plataforma web ligera y autohospedable diseñada para conectar vecinos con emprendimientos locales. Fomenta la economía circular permitiendo encontrar servicios y productos en el barrio de manera rápida y sencilla.

## ✨ Características Principales

### 🌐 Sitio Público (Frontend)
- **Búsqueda Inteligente**: Buscador en tiempo real que indexa nombres, categorías y descripciones.
- **Filtros por Categoría**: Navegación rápida por rubros (con conteo de locales disponibles).
- **Ordenamiento Flexible**:
  - ⭐ Mejor valorados (Calidad)
  - 🔥 Más populares (Cantidad de votos)
  - 🔤 Alfabético
- **Sistema de Calificaciones**: Los vecinos pueden puntuar (1-5 estrellas) y dejar reseñas.
- **Contacto Directo**: Botón flotante para iniciar chat de **WhatsApp** directamente con el dueño del negocio.
- **Redes Sociales**: Integración con Instagram, Facebook, TikTok y X (Twitter).
- **Diseño Responsivo**: Optimizado para móviles y escritorio.

### 🛡️ Panel de Administración (Backend)
- **Gestión de Negocios**: Crear, editar, pausar (ocultar) o eliminar fichas de negocios.
- **Moderación de Comentarios**: Sistema de aprobación previa para las reseñas de los vecinos.
- **Gestión de Categorías**: Crear nuevos rubros dinámicamente.
- **Filtro de Palabras Prohibidas**: Lista negra configurable para bloquear comentarios ofensivos automáticamente.
- **Seguridad**: Protección contra ataques de fuerza bruta en el login y validación CSRF en formularios.

---

## 📋 Requisitos del Sistema

- **Servidor Web**: Apache o Nginx.
- **PHP**: Versión 7.4 o superior.
- **Base de Datos**: MySQL o MariaDB.
- **Extensiones PHP**: `pdo`, `pdo_mysql`.

---

## 🚀 Instalación Pasos a Paso

El sistema cuenta con un **asistente de instalación automático** para facilitar la puesta en marcha.

1. **Descargar y Descomprimir**:
   Clona este repositorio o descarga el ZIP y colócalo en tu carpeta pública (`www`, `htdocs`, etc.).

2. **Iniciar el Asistente**:
   Abre tu navegador y ve a:
   `http://localhost/vecinal/install.php`
   *(Reemplaza `vecinal` por el nombre de tu carpeta)*

3. **Paso 1: Bienvenida**:
   El sistema verificará los requisitos básicos. Haz clic en "Comenzar Instalación".

4. **Paso 2: Base de Datos**:
   Ingresa las credenciales de tu servidor MySQL (Host, Usuario, Contraseña).  
   *Nota: El instalador intentará crear la base de datos `directoriovecinal` automáticamente si no existe.*

5. **Paso 3: Configuración del Administrador**:
   - Define un **Nombre de Usuario** y **Contraseña** para el panel de control.
   - Ingresa el **Número de WhatsApp del Administrador** (solo números, ej: `569XXXXXXXX`). Este número recibirá las sugerencias de nuevos negocios desde el sitio público.

6. **Finalizar**:
   Una vez completado, verás un mensaje de éxito. **IMPORTANTE:** Por seguridad, elimina el archivo `install.php` de tu servidor.

---

## 📖 Guía de Uso

### Para el Administrador 🕵️‍♂️
1. Accede a `/login.php` con tus credenciales.
2. **Dashboard**:
   - **Agregar Negocio**: Completa el formulario con nombre, descripción, teléfono, horario y redes.
   - **Categorías**: Marca los rubros que apliquen. Si falta uno, créalo en el panel lateral derecho.
   - **Etiquetas**: Agrega palabras clave separadas por comas (ej: "pan, masa madre, vegano") para mejorar la búsqueda sin ensuciar la descripción visible.
3. **Moderación**:
   - En la parte inferior verás los comentarios pendientes. Apruébalos para que sean visibles o elimínalos si son spam.
4. **Palabras Prohibidas**:
   - Edita la "Lista Negra" en el panel lateral para añadir términos que el sistema bloqueará automáticamente en los comentarios.

### Para el Vecino (Usuario) 🙋‍♀️
1. Entra al sitio principal.
2. Usa la barra de búsqueda o selecciona una categoría.
3. Haz clic en **"Ver más detalle"** en cualquier tarjeta para ver la descripción completa, opiniones y calificar.
4. Si quieres contactar al vendedor, pulsa el botón de **WhatsApp**.

---

## 📂 Estructura del Proyecto

```
/
├── admin.php            # Panel de control principal
├── admin_acciones.php   # Procesador de acciones (aprobar/eliminar)
├── index.php            # Página principal (Frontend)
├── install.php          # Asistente de instalación
├── login.php            # Inicia sesión admin
├── procesar_comentario.php # API para recibir reseñas
├── assets/              # Imágenes y recursos estáticos
├── css/                 # Hojas de estilo
├── includes/
│   ├── db.php           # Conexión a BD (carga config.php)
│   ├── config.php       # (Generado) Credenciales y constantes
│   └── functions.php    # Funciones globales de búsqueda y renderizado
└── js/                  # Scripts del frontend
```

## ⚠️ Notas de Seguridad

- **Eliminar install.php**: Una vez instalado, este archivo es un riesgo de seguridad. Bórralo.
- **Permisos**: Asegúrate de que la carpeta `includes/` tenga permisos de escritura durante la instalación para generar el archivo `config.php`.

---

## 📄 Licencia

Este proyecto es de código abierto. ¡Siéntete libre de usarlo para tu comunidad!
Desarrollado con ❤️ para potenciar la economía local.
