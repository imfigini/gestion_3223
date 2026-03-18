# Para migrar a 3.22.3

## Armar el docker con guarani

### 1. Se debe tener copiado el código de la versión anterior (3.19.0.1) dentro de este docker

- Se debe haber generado el código de G3.19.0.1 según se detalla en: <https://github.com/imfigini/docker-enerc-319>
- Copiar la carepta (manteniendo todos los persmisos) **docker-enerc-319/gestion_31901** en el proyecto actual y renombrarla (ya que al finalizar quedará en la nueva versión)

```bash
# Asumiendo que docker-enerc-319 y docker-enerc-322 están a la misma altura (son directorios paralelos)
sudo cp -ra ../docker-enerc-319/gestion_31901 .
mv gestion_31901 gestion_3223
```

```bash
# Fuera del contenedor, en la raiz del proyecto "docker-enerc-322"
svn co https://colab.siu.edu.ar/svn/guarani3/nodos/enerc/3w/trunk/3.22.3/ autogestion_3223
```

### 2. Generar la imagen de docker

```bash
./build74.sh
docker compose up -d
```

### 3. Cargar la bd

```bash
docker compose exec -T db dropdb -U postgres guarani3
docker compose exec -T db createdb -U postgres guarani3
docker compose exec -T db psql -U postgres guarani3 < guarani3.20260218.sql
```

### 4. Comenzar la migración

Entrar al contenedor

```bash
docker exec -ti gestion_incaa_php74 bash
```

1. Calcular los diferenciales de metadatos, en formato XML que facilitará su incorporación en la próxima versión, ejecutando, desde la carpeta bin (/gestion/bin):

    ```bash
    cd bin
    ./guarani esquema_pers exportar
    ```

    Si dice que no está incializada:

    ```bash
    ./guarani esquema_pers iniciar
    ./guarani esquema_pers exportar     # Demora un poco
    ```

    El resultado de dicha acción quedará en la carpeta /gestion/personalizacion/metadatos.
    Importante: Controlar los mensajes que surgen de aplicar el comando anterior.

2. Desactivar el esquema de personalizaciones para evitar conflictos de SVN al cambiar de versión. Dentro de la carpeta 'bin' ejecutar:

    ```bash
    ./guarani esquema_pers desactivar
    ```

3. Verificar si hay cambios para subir al repositorio, ejecutando dentro de la carpeta de Guaraní.

    ```bash
    # Desde afuera del contenedor.
    cd gestion_3223     #carpeta con el código de gestión
    svn status
    ```

    Si dentro del directorio de personalizaciones aparece el signo ?, en PRODUCCIÓN habrá que hacer svn add.

4. Acá en producción habrá que ver el tema de los add y commit para versionar el resultado de los comandos anteriores.

### 5. Actualizar el entorno de desarrollo a la nueva versión

1. Cambiar la versión del código, ir a la nueva versión

    ```bash
    # Fuera del contenedor, dentro de la carpeta del proyecto "gestion_3223"
    svn switch https://colab.siu.edu.ar/svn/guarani3/nodos/enerc/gestion/trunk/3.22.3 --ignore-ancestry
    # Ver como quedó el switch:
    svn status
    # y verificar que no existan archivos con estado 'S'.
    ```

2. Verificar las versiones de composer (2) y de yarn (1.19.1 o superior)

    ```bash
    composer --version  
    # Composer version 2.9.5 2026-01-29 11:40:53
    # PHP version 7.4.33 (/usr/local/bin/php)
    yarn --version      
    # 1.22.19
    ```

3. Instalar vía Composer las dependencias del proyecto. Posicionados en la raíz <path proyecto Guaraní>, ejecutar:

    ```bash
    # Dentro del contenedor "gestion_incaa_php74". Desde la raiz del proyecto (/gestion)
    cd /gestion
    composer install
    # Si pregunta por cambios encontrados, contestar "y" para descartar los cambios que se hayan realizado.
    ```

    Verificar que el comando anterior finalice sin errores para continuar.

### 6. Instalar el framework SIU-Toba para la nueva versión

1. Instalar el proyecto

    ```bash
    # Dentro del contenedor (gestion_incaa_php74)
    cd bin
    export TOBA_INSTANCIA=desarrollo
    export TOBA_INSTALACION_DIR=/gestion/instalacion
    ./toba instalacion instalar
    ```

    Completar (ser cuidadoso con esto!!):

    - Nombre del Alias: guarani3
    - Nro desarrollador: 1227
    - Se trata de una instalacion de producción?: n
    - Nombre de la instalación: guarani3
    - Ubicación: db
    - Puerto: 5432
    - Usuario: postgres
    - Clave: postgres
    - Base de datos: guarani3
    - Nombre del schema a usar: desarrollo
    - Toba - Clave (usuario "toba"): toba

2. Darle permisos a las siguientes carpetas de manera recursiva para que el usuario con el que se ejecuta Apache pueda escribir.

    ```bash
    # Desde la compu, afuera del contenedor!!
    cd gestion_3223
    sudo chown -R $(whoami):www-data www temp instalacion vendor/siu-toba/framework/www vendor/siu-toba/framework/temp
    chmod 775 -R www temp instalacion vendor/siu-toba/framework/www vendor/siu-toba/framework/temp
    ```

3. Crear un link simbólico a toba.conf

    ```bash
    # Dentro del contenedor (gestion_incaa_php74)
    ln -s /gestion/instalacion/toba.conf /etc/apache2/sites-available/gestion.conf
    a2ensite gestion.conf
    service apache2 reload
    ```

4. Agregar los parámetros de localización de fop al final del archivo de inicialización de la instalación Toba

    Modificar el archivo **gestion_3223/instalacion/instalacion.ini**

    ```bash
    [xslfo]
    fop=/gestion/php/3ros/fop/fop
    ```

5. Cargar el proyecto

    ```bash
    # Adentro del contenedor. (gestion_incaa_php74)
    bin/guarani cargar -d /gestion
        # Desea agregar el alias de apache al archivo toba.conf?: Si
    service apache2 reload
    ```

6. Crear la bd

    ```bash
    # Adentro del contenedor. (gestion_incaa_php74)
    bin/guarani  instalar
    ```

7. Levantar la BD del INCAA dentro del contenedor de postgres

    ```bash
    # Desde la compu, afura del contenedor
    docker compose exec -T db dropdb -U postgres guarani3
    docker compose exec -T db createdb -U postgres guarani3
    docker compose exec -T db psql -U postgres guarani3 < guarani3.20260218.sql
    ```

### 7. Continuar con la actualización del entorno de desarrollo a la nueva versión

1. Regenerar la instancia Toba. Dentro de la carpeta 'bin' ejecutar:

    ```bash
    cd bin
    ./toba instancia regenerar -i desarrollo
    # Nota: ante la pregunta "Desea conservar datos locales como usuarios y logs? (Si o No)" responder "n".
    ```

2. Migrar la base de datos de negocio. Dentro de la carpeta 'bin'ejecutar:

    ```bash
    ./guarani migrar_base
    ```

    Importante:: si como parte de las personalizaciones tienen el caso de vistas que referencian a tablas (u otras vistas) que desde el SIU modificamos, pueden tener errores en la migración. En ese escenario, lo recomendado es borrarlas, migrar y luego volver a crearlas.

3. En caso de no tener una configuración anterior de la manera de ver el menú de la aplicación, se puede establecer de la siguiente manera: Para ello, dentro de la carpeta <path proyecto Guaraní> ejecutar:

    ```bash
    cd /gestion
    cp menu.ini.tmpl menu.ini
    # Completar el archivo menu.ini (Asignarle un número de configuración para que se vea bien el menu, sino se rompe)
    ```

4. Configurar la API REST (de esto no probé nada)

### 8. Migrar las personalizaciones

Luego de seguir los pasos anteriores, se tiene una instalación de la versión 3.22.x del sistema tal como la distribuye el SIU. Ahora es el turno de incorporar las personalizaciones desarrolladas en versiones anteriores.

1. Mergear la carpeta personalizacion a la nueva versión

    En la instancia actual de la actualización, la carpeta personalizacion tiene únicamente los archivos distribuidos por el SIU. Se debe combinar con las personalizaciones realizadas en la versión anterior, realizando la acción svn merge. Usando la línea de comandos, posicionados en la carpeta raíz del proyecto (<path proyecto Guaraní>) ejecutar:

    ```bash
    # Fuera del contenedor, dentro de la carpeta del proyecto "gestion_3223"
    svn merge -r0:HEAD https://colab.siu.edu.ar/svn/guarani3/nodos/enerc/gestion/trunk/3.19.0/personalizacion/ ./personalizacion/
    ```

2. Activar el esquema de personalizaciones

    ```bash
    # Dentro del contenedor "gestion_incaa_php74", carpeta 'bin'
    cd bin
    ./guarani esquema_pers iniciar
    ```

3. Chequear conflictos de las personalizaciones con la nueva versión

    Dado que el sistema Guaraní funciona sobre el framework SIU-Toba, utilizando su esquema de metadatos, es necesario chequear si existe algún conflicto entre las personalizaciones realizadas y la nueva versión. Dentro de la carpeta 'bin' del proyecto Guaraní ejecutar:

    ```bash
    # Dentro del contenedor "gestion_incaa_php74", carpeta 'bin'
    ./guarani esquema_pers conflictos
    ```

4. Importar las personalizaciones

    A continuación se procede a incorporar las personalizaciones desarrolladas en la versión anterior a la actual. Dentro de la carpeta 'bin' del proyecto Guaraní ejecutar:

    ```bash
    # Dentro del contenedor "gestion_incaa_php74", carpeta 'bin'
    ./guarani esquema_pers importar
    ```

5. En PRODUCCIÓN

- Agregar al repositorio las personalizaciones importadas
- Exportar las personalizaciones
- Versionar las personalizaciones

### 9. URL

<http://localhost:1050/guarani/3.22/>

### 8. Si hay errores de permisos en la aplicación

Darle nuevamente permisos a las siguientes carpetas de manera recursiva para que el usuario con el que se ejecuta Apache pueda escribir

```bash
# Fuera del contenedor, dentro de la carpeta del proyecto "gestion_3223"
cd gestion_3223
sudo chown -R $(whoami):www-data www temp instalacion vendor/siu-toba/framework/www vendor/siu-toba/framework/temp
chmod 775 -R www temp instalacion vendor/siu-toba/framework/www vendor/siu-toba/framework/temp
```

### 9. Si se quieren resetear las claves (123456)

Desde afuera (dbeaver por ejemplo):

- host: localhost
- port: 5450
- database: guarani3

```sql
UPDATE negocio.mdp_personas
    SET clave = '$2a$10$bPEtb1gPLMduHUgJsvq.V.D9c0uognsVFc2e39Ry3Gpbfgu9Znpf6'
WHERE true;
```

### 10. Para que ande el motor de reportes Jasper Reports

Habría que programar una tarea que levante la utilidad PHP-Java Bridge

```bash
java -jar /gestion/vendor/siu-toba/jasper/JavaBridge/WEB-INF/lib/JavaBridge.jar SERVLET_LOCAL:8081
```

## Autogestión

<https://documentacion.siu.edu.ar/wiki/SIU-Guarani/version3.22.0/actualizacion_con_personalizaciones/3w>

### 1. Instalar la nueva versión en ambiente de desarrollo



### 2. Dar permisos a las siguientes carpetas de manera recursiva para que el usuario con el que se ejecuta Apache pueda escribir.

```bash
# Desde la compu, afuera del contenedor!!
cd autogestion_3223
sudo chown -R $(whoami):www-data instalacion/log/ instalacion/cache/ instalacion/temp/ instalacion/operaciones_inactivas/ src/siu/www/js/escalas/ src/siu/www/temp/
chmod 775 -R instalacion/log/ instalacion/cache/ instalacion/temp/ instalacion/operaciones_inactivas/ src/siu/www/js/escalas/ src/siu/www/temp/
```

### 3. Editar los archivos de configuración

Armar los archivos de configuración a partir de los templates. Dentro de la carpeta 'instalación' (<path proyecto 3w>/instalacion):

```bash
# Desde la compu, afuera del contenedor!!
cd autogestion_3223/instalacion
cp alias_template.conf alias.conf
cp config_template.php config.php
cp login_template.php login.php
# Editar los archivos alias.conf y config.php

###################
# Para mi entorno local que ya los tengo preparados: 
# Desde la raiz del proyecto "docker-enerc-322"
cp config/alias.conf autogestion_3223/instalacion
cp config/config.php autogestion_3223/instalacion
cp config/login.php autogestion_3223/instalacion
```

### 4. Instalar las dependencias del proyecto

```bash
# Dentro del contenedor
docker exec -ti autogestion_incaa_php74 bash
cd /g3w3
composer install
```

### 5. Configurar el servidor web

```bash
ln -s /g3w3/instalacion/alias.conf /etc/apache2/sites-enabled/enerc.conf
service apache2 reload
```

### 6. URL Autogestión

<http://localhost:1051/enerc/3.22/>

### 7. Traer las personalizaciones

```bash
# Fuera del contenedor. Desde la raiz del proyecto "docker-enerc-322"
sudo cp -ra ../docker-enerc-319/autogestion_31901/src/pers ./autogestion_3223/src/pers
sudo cp -ra ../docker-enerc-319/autogestion_31901/src/pers_gestion ./autogestion_3223/src/pers_gestion
```
