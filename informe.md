# Informe Entrega 3 Base de Datos
## 1. Estructura del proyecto
E3/  
├── css/  
│   └── style.css # Estilos globales de la aplicación  
├── php/  
│   ├── index.php # Login de usuarios  
│   ├── validar_login.php # Procesamiento del login  
│   ├── main.php # Página principal tras iniciar sesión  
│   ├── registro.php # Registro de nuevos usuarios  
│   ├── procesar_registro.php # Procesa el formulario de registro  
│   ├── crear_viaje.php # Formulario para crear un viaje  
│   ├── procesar_crear_viaje.php # Procesa el formulario de crear viaje  
│   ├── procesar_busqueda.php # procesa el formulario para mostrar reservas disponibles  
│   ├── desplegar_viaje.php # Vista del itinerario del viaje  
│   ├── cerrar_sesion.php # Cierre de sesión  
│   └── utils.php # Conexión a la base de datos  
├── stored_procedure_trigger.sql # SP para puntos y su trigger

## 2.1 Manejo de usuarios
En index.php se muestra el formulario para ingresar el usuario y el boton para registrar que lleva a registro.php.
En procesar_registro.php se obtienen los datos del formulario, se revisa si la contraseña repetida es correcta, luego se accede a la base de datos, para revisar si el correo ya esta registrado en la tabla persona, se muestra el error correspondiente en registro.php, si no ocurre error, se realiza la sentencia sql para insertar los datos en la tabla Persona y luego en la tabla Usuario, se muestra el mensaje del correcto registro de usuario.
En validar_login se recibe el formulario desde index, se conecta a la base de datos y se busca el correo del usuario segun su usuario en una tabla joined de Persona y Usuario, si no se encuentra en esta tabla, se muestra el error de "usuario no existe" si se encuentra pero la contraseña no coincide, se muestra el error de "Clave erronea". 
Al ingresar un usuario y contraseña validos se lleva a main.php.

## 2.2 Creación de un viaje
En crear_viaje.php se muestra un formulario para busqueda de reservas según una fecha de inicio y una de fin, al usarla se muestran las reservas disponibles en el segundo formulario, este formulario es para la creacion de la agenda, contiene un campo para su etiqueta y las reservas buscadas se muestran por tipo con algunos datos para identificarlas y una checkbox para seleccionarlas para la agenda, hacer clic en el botón de crear viaje se envia el formulario con la etiqueta y un arreglo de las ids para las reservas seleccionadas a procesar_crear_viaje.php.
En procesar_crear_viaje.php se obtienen los datos del formulario anterior, se conecta a la base de datos, se utiliza el username del usuario loggeado en una consulta para encontrar su correo, luego se realiza la sentencia para crear la agenda con el correo del usuario y la etiqueta del formulario, luego se obtiene la id de la agenda recien creada, luego se utiliza en la sentencia para actualizar los valores de cada reserva con id en el arreglo "reservas_validas" que obtiene las reservas checkeadas en "reservas_seleccionadas" donde se cambia su estado a "No disponible" y su "agenda_id" al id de la agenda recién creada. Para usar el arreglo dentro del IN de la sentencia se baso en código <a href="https://phpdelusions.net/pdo#in" target="_blank">phpdelusions.net</a>.
El formulario de busqueda de reservas disponibles es procesado en procesar_busqueda.php, este recibe la fecha de inicio y de fin, estas son usadas para revisar que las fechas dentro de cada reserva esten en entre ellas. Se realiza una consulta para cada tipo de reserva; transporte, hospedaje y panorama, a transporte y hospedaje se le agrega el atributo tipo para diferenciar entre tren, bus o avion y entre hotel o airbnb, luego se guardan en el arreglo "reservas_por_tipo" mientras que tengan atributos representativos, luego se devuelve este arreglo como "reservas_disponibles" de la sesión.

El SP y trigger pedidos se encuentran en stored_procedure_trigger, el trigger ejecuta el SP cada vez que se crea una agenda. El SP usa el id de la agenda creada para encontrar todas sus reservas, sumando el monto de cada una en una variable, esta luego se divide por 1000, se redondea y finalmente se suman a los puntos del usuario correspondiente al correo_usario de la agenda creada.

Para integrarlo a la base de datos se debe ejecutar en la consola de sql:
```sql
\i stored_procedure_trigger.sql
```

No se pudo implementar: Agregar participantes al viaje a crear, Transacción para reasignar empleados, transacción para eliminar empleados.

## 2.3 Despliegue de un viaje
En desplegar_viaje.php se conecta a la base de datos y se encuentra el correo del usuario a traves del username del usuario loggeado, luego se encuentran sus agendas a través de este correo, luego en html se muestran contenedores para cada agenda con su etiqueta, dentro de estos se encuentran por orden una tabla de transportes, luego hospedajes, panoramas y finalmente los participantes de los panoramas, se muestran los atributos más representativos de cada reserva, incluyendo la columna tipo para transportes y hospedajes.
Si no tiene algun tipo de reserva o participante en la agenda se indica con un texto en pantalla, al igual que si el usuario no tiene ninguna reserva. Finalmente hay un botón para volver a main.php.
Para realizar la consulta para encontrar participantes se uso código basado de <a href="https://phpdelusions.net/pdo#in" target="_blank">phpdelusions.net</a>.

## 2.4 Consulta estructurada
En consulta.php se encuentra el formulario para realizar la consulta estructurada, para esto se conecta a la base de datos, luego se utiliza la funcion preg-match para restringir los campos ingresados, para la columna a seleccionar se permiten letras, espacios, guiones bajos "\_" , comas "," y "*"; para el campo del WHERE solo se permiten letras y "_", finalmente en el campo del valor solo se permiten letras, numeros, espacios, guiones bajos "\_" , puntos "." y "@", esto para poder buscar por correo y por valores numericos como estrellas o montos. Estas restricciones buscan evitar la inyección de código.
Luego se revisa si los campos WHERE y el valor a buscar no estan vacios, si no lo estan se realiza la consutlta completa en sql SELECT A FROM B WHERE C = valor, si estan vacios se realiza la consulta solo hasta SELECT A FROM B.

## Referencias
Documentacion de funciones php:

<a href="https://www.php.net/manual/es/function.preg-match.php" target="_blank">https://www.php.net/manual/es/function.preg-match.php</a>

Usar arreglo para IN en sql:

<a href="https://phpdelusions.net/pdo#in" target="_blank">https://phpdelusions.net/pdo#in sección: 15 Prepared statements and IN clause</a>