# Editor de tours: formato, idiomas, incluye/no incluye y reserva

## Para el viajero (página del tour)
- **Descripción, Encuentro y recogida, Información importante y pasos del itinerario** aceptan formato: negritas, cursivas,
  subtítulos, listas y recuadros destacados. Los textos antiguos sin formato se ven igual que antes.
- **Incluye / No incluye**: tarjetas verde y roja con cada elemento en su recuadro redondeado.
- **Caja de reserva**: fecha + viajeros (2 por defecto) + total. Se multiplica el **primer precio de la lista** (pon primero el
  «por persona») por el número de viajeros: 2 personas = 2 × precio, 3 personas = 3 × precio (se suma una persona más).
  Al reservar, la fecha y el número de personas llegan ya llenos en el formulario y en el mensaje de WhatsApp.

## Para el equipo (panel → Tours)
- Arriba marcas **en qué idioma escribes** (ES / PT / EN). En el panel «Idiomas» solo aparecen los idiomas que faltan.
- **Barra de formato** sobre cada texto (también atajos Ctrl+B / Ctrl+I). Lo importante en **negrita** llama más la atención.
- **Incluye / No incluye**: sugerencias con un toque (Guía, Transporte, Entradas…), contador y tarjetas de colores.
- Nuevos apartados: **Encuentro y recogida** e **Información importante** (con su traducción).
- **Idiomas → Itinerario**: cada paso se traduce debajo de los demás textos, en cada idioma.
- El botón «Traducir» ahora también traduce encuentro, información importante y el itinerario.
  Requiere `TRADUCTOR_KEY` en el `.env` (DeepL gratuito: https://www.deepl.com/pro-api).
- El blog usa el mismo selector de idioma.

## Otros ajustes
Logo del menú completo (se recortaba) · portada más clara · foto del Staria sin pixelar (reemplázala por una de 1200 px o más
para que luzca mejor) · footer con MAYO VIAGENS y RUC 20616380355.

## Traductor gratuito + nombres propios
El botón verde ya funciona **sin clave**. Conserva el formato y no traduce nombres propios (Machu Picchu, Cusco, Pisac, Moray, Maras,
Qorikancha…); «Valle Sagrado» pasa a «Vale Sagrado» / «Sacred Valley». Agrega tus nombres en `config/traductor.php`.
Si un nombre se pierde en la traducción, ese texto se deja sin traducir (nunca dañado). Ver `TRADUCTOR-CHATGPT.md`.

## Redes sociales
Facebook, Instagram y TikTok en el footer (botones juntos, con transición al pasar el mouse). Los enlaces están en `config/social.php`
(o `MAYO_FACEBOOK`, `MAYO_INSTAGRAM`, `MAYO_TIKTOK` en el `.env`). Se quitaron los parámetros de rastreo de los enlaces.

## Elegir imágenes ya subidas (solo tours)
En el editor de tours, junto a «+ Agregar imagen» hay **«📁 Elegir de mis imágenes»**: abre tus imágenes de tours ya subidas
(con buscador, y en qué tour se usa cada una), marcas varias y se agregan sin volver a subirlas. Funciona en la galería y en los pasos del itinerario.
Si una imagen la usan varios tours, al quitarla de uno **el archivo se conserva** para los demás.
