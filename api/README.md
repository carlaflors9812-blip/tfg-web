# Flask KPIs Normalizado

## Pasos
1. Crea entorno e instala dependencias:
   ```bash
   pip install flask flask_sqlalchemy flask_cors sqlalchemy pandas
   ```

2. Crea la base de datos (lee CSV desde `csv/` y normaliza datos):
   ```bash
   python crear_base_datos.py
   ```
   Verás un resumen de filas insertadas.

3. Lanza la API:
   ```bash
   flask --app main run --debug
   ```

## Notas
- `assets/provincia_coords.json` tiene **claves normalizadas** (minúsculas, sin tildes).
- `main.py` normaliza parámetros de usuario (ignora mayúsculas/tildes).
