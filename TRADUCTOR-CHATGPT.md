# Traductor (botón verde «Traducir a los idiomas que faltan»)

**Ya funciona sin configurar nada**: usa un traductor gratuito (Google gratuito, con respaldo en MyMemory). Conserva el formato
y **no traduce los nombres propios** (Machu Picchu, Cusco, Pisac, Moray, Maras, Qorikancha, Ollantaytambo…); «Valle Sagrado» pasa a
«Vale Sagrado» / «Sacred Valley». Para agregar tus propios nombres, edita `config/traductor.php` (`nombres_propios`).
Es un servicio gratuito y no oficial: si algún día falla o se limita, el panel te lo dice y puedes conectar ChatGPT (abajo).

## Mejor calidad: ChatGPT (opcional)

El botón traduce con **ChatGPT (OpenAI)**: nombre, duración, descripción, encuentro y recogida, información importante,
incluye / no incluye, pasos del itinerario y precios. **Solo al idioma que pides**: el botón verde traduce a los que
faltan; el botón de cada idioma («✦ Traducir solo a Português») traduce solo a ese. Conserva negritas, cursivas, listas y saltos
de línea, y no traduce nombres de lugares (Machu Picchu, Qorikancha…).

## Activarlo (5 minutos, una sola vez)
1. Entra a https://platform.openai.com → **API keys** → *Create new secret key* → copia la clave (empieza con `sk-`).
   > La API es aparte de ChatGPT Plus: en **Billing** agrega saldo (con 5 USD alcanza para cientos de tours).
2. En el `.env` del servidor (Hostinger → carpeta del sitio → archivo `.env`) agrega:
   ```
   OPENAI_API_KEY=sk-tu-clave
   OPENAI_MODEL=gpt-4o-mini
   ```
3. En SSH: `php artisan config:clear` (o `bash deploy.sh`). Listo: el botón verde ya funciona.

`gpt-4o-mini` es muy barato (un tour completo cuesta menos de 1 centavo de dólar). Para máxima calidad pon `OPENAI_MODEL=gpt-4o`.

## Notas
- La clave **nunca** va a GitHub: solo en el `.env` del servidor (el `.env` ya está ignorado por git). En tu PC pon la misma clave en tu `.env` para probar.
- Si un idioma ya tiene texto, no se pisa: marca «Reemplazar traducciones que ya escribí» para volver a traducir.
- Revisa siempre las traducciones antes de guardar.
- Errores comunes: *401* = clave mal copiada · *429* = sin saldo (Billing) · *no encuentra el modelo* = revisa `OPENAI_MODEL`.
