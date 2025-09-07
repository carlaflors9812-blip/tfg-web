# crear_base_datos.py
import os
import math
import pandas as pd
import numpy as np
import unicodedata
from datetime import datetime, date
from sqlalchemy import create_engine
from sqlalchemy.orm import sessionmaker
from model import Base, Customer, Order, Product, Promotion, Venta


def normalize_str(s):
    if s is None or (isinstance(s, float) and math.isnan(s)):
        return None
    s = str(s).strip()
    if s == "" or s.lower() in {"nan", "none", "null"}:
        return None
    s = unicodedata.normalize("NFKD", s).encode("ascii", "ignore").decode("ascii")
    return s

def to_bool(x):
    if x is None or (isinstance(x, float) and math.isnan(x)):
        return False
    if isinstance(x, bool):
        return x
    s = str(x).strip().lower()
    return s in {"1","true","t","yes","y","si","s","verdadero","v"}

def to_int_or_none(x):
    if x is None or (isinstance(x, float) and math.isnan(x)):
        return None
    try:
        return int(float(x))
    except Exception:
        return None

def to_float_or_none(x):
    if x is None or (isinstance(x, float) and math.isnan(x)):
        return None
    try:
        return float(x)
    except Exception:
        return None

def to_datetime_or_none(x):
    # Devuelve datetime.datetime o None (nunca NaT)
    try:
        ts = pd.to_datetime(x, errors="coerce", utc=False)
    except Exception:
        return None
    if ts is None or pd.isna(ts):
        return None
    if isinstance(ts, pd.Timestamp):
        return ts.to_pydatetime().replace(tzinfo=None)
    return None

def to_date_or_none(x):
    # Devuelve datetime.date o None (nunca NaT)
    dt = to_datetime_or_none(x)
    return dt.date() if dt else None

def read_csv_fallback(path):
    for enc in ("utf-8", "cp1252", "latin-1"):
        try:
            return pd.read_csv(
                path, encoding=enc, keep_default_na=True,
                na_values=["", "nan", "NaN", "NULL", "None"]
            )
        except Exception:
            continue
    return pd.read_csv(path)

# ---------------- conexión y schema ----------------
if os.path.exists("database.db"):
    os.remove("database.db")

engine = create_engine("sqlite:///database.db")
Base.metadata.drop_all(engine)
Base.metadata.create_all(engine)
Session = sessionmaker(bind=engine)
session = Session()

# ---------------- leer CSVs (sin parse_dates) ----------------
df_customers = read_csv_fallback("csv/customers.csv")
df_products  = read_csv_fallback("csv/products.csv")
df_promos    = read_csv_fallback("csv/promotions.csv")
df_orders    = read_csv_fallback("csv/orders.csv")
df_ventas    = read_csv_fallback("csv/ventas.csv")
# ---------------- eliminar duplicados para evitar conflictos de PK ----------------
df_customers.drop_duplicates(subset=["CustomerID"], inplace=True)
df_customers = df_customers[df_customers["CustomerID"].notna()]

df_products.drop_duplicates(subset=["ProductID"], inplace=True)
df_products = df_products[df_products["ProductID"].notna()]

df_promos.drop_duplicates(subset=["CodigoPromocion"], inplace=True)

df_orders.drop_duplicates(subset=["OrderID"], inplace=True)
df_orders = df_orders[df_orders["OrderID"].notna()]

df_ventas.drop_duplicates(subset=["OrderID","ProductID"], inplace=True)


# ---------------- limpiar strings genéricos ----------------
for df in (df_customers, df_products, df_promos, df_orders, df_ventas):
    for col in df.columns:
        if df[col].dtype == object:
            df[col] = df[col].apply(normalize_str)

# Asegurar NaN/NaT -> None (objeto) en todo DataFrame
for df in (df_customers, df_products, df_promos, df_orders, df_ventas):
    df.replace({np.nan: None}, inplace=True)

# ---------------- construir objetos campo a campo ----------------
# CUSTOMERS
customers = []
for _, r in df_customers.iterrows():
    customers.append(Customer(
        CustomerID = normalize_str(r.get("CustomerID")),
        CP = normalize_str(r.get("CP")),
        Ciudad = normalize_str(r.get("Ciudad")),
        Provincia = normalize_str(r.get("Provincia")),
        ComunidadAutonoma = normalize_str(r.get("ComunidadAutonoma")),
    ))

# PRODUCTS
products = []
for _, r in df_products.iterrows():
    products.append(Product(
        ProductID = normalize_str(r.get("ProductID")),
        Nombre = normalize_str(r.get("Nombre")),
        Marca = normalize_str(r.get("Marca")),
        CategoriaProducto = normalize_str(r.get("CategoriaProducto")),
        Seccion = normalize_str(r.get("Seccion")),
        Temporada = normalize_str(r.get("Temporada")),
        PosicionEnTienda = normalize_str(r.get("PosicionEnTienda")),
    ))

# PROMOTIONS
promotions = []
for _, r in df_promos.iterrows():
    promotions.append(Promotion(
        CodigoPromocion = normalize_str(r.get("CodigoPromocion")),
        TipoPromocion   = normalize_str(r.get("TipoPromocion")),
        ValorPromocion  = to_float_or_none(r.get("ValorPromocion")),
    ))

# ORDERS (NUNCA pasar NaT/NaN)
orders = []
for _, r in df_orders.iterrows():
    orders.append(Order(
        OrderID         = normalize_str(r.get("OrderID")),
        CustomerID      = normalize_str(r.get("CustomerID")),
        OrderDateTime   = to_datetime_or_none(r.get("OrderDateTime")),
        Devolucion      = to_bool(r.get("Devolucion")),
        FechaDevolucion = to_date_or_none(r.get("FechaDevolucion")),
    ))

# VENTAS
ventas = []
for _, r in df_ventas.iterrows():
    ventas.append(Venta(
        OrderID              = normalize_str(r.get("OrderID")),
        ProductID            = normalize_str(r.get("ProductID")),
        CodigoPromocion      = normalize_str(r.get("CodigoPromocion")),
        FechaVenta           = to_date_or_none(r.get("FechaVenta")),
        VolumenVenta         = to_int_or_none(r.get("VolumenVenta")),
        Precio               = to_float_or_none(r.get("Precio")),
        PrecioPromocion      = to_float_or_none(r.get("PrecioPromocion")),
        CosteUnitario        = to_float_or_none(r.get("CosteUnitario")),
        StockInicialPeriodo  = to_int_or_none(r.get("StockInicialPeriodo")),
        StockFinalPeriodo    = to_int_or_none(r.get("StockFinalPeriodo")),
    ))

# ---------------- insertar en orden correcto ----------------
try:
    session.add_all(customers)
    session.add_all(products)
    session.add_all(promotions)
    session.add_all(orders)
    session.add_all(ventas)
    session.commit()
    print(f"Inserted -> customers: {len(customers)}, products: {len(products)}, promotions: {len(promotions)}, orders: {len(orders)}, ventas: {len(ventas)}")
    print("Base de datos creada y poblada (fechas/enteros/booleans saneados).")
except Exception as e:
    session.rollback()
    print("Error al poblar la base de datos:", e)
    raise
finally:
    session.close()