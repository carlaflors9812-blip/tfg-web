'''
Esta es la logica de la API - Se ejecuta con "flask --app main run --debug"
Adaptado al nuevo esquema normalizado (Customer, Order, Product, Promotion, Venta)
'''

from flask import Flask, request, jsonify
from model import Venta, Product, Customer, Order, Promotion
from flask_sqlalchemy import SQLAlchemy
from sqlalchemy import func, extract, create_engine, case, distinct, or_
from sqlalchemy.orm import scoped_session, sessionmaker
from flask_cors import CORS
import json
import unicodedata

app = Flask(__name__)
CORS(app)

# Conector Base de datos
conector_base_datos = "sqlite:///database.db"
app.config["SQLALCHEMY_DATABASE_URI"] = conector_base_datos
app.config["SQLALCHEMY_TRACK_MODIFICATIONS"] = False

engine = create_engine(conector_base_datos, pool_size=20, max_overflow=30, pool_timeout=30)
db = SQLAlchemy(app)
Session = scoped_session(sessionmaker(bind=engine))


# --- Utils de normalización (para claves y parámetros con tildes/mayúsculas) ---
def normalize_str(s):
    if s is None or (isinstance(s, float) and math.isnan(s)):
        return None
    s = str(s).strip()
    if s == "" or s.lower() in {"nan", "none", "null"}:
        return None
    return s  # conserva acentos y caracteres especiales


# --- Cargar coordenadas de provincias con claves normalizadas ---
with open('assets/provincia_coords.json', 'r', encoding='utf-8') as f:
    _coords_raw = json.load(f)
# asegurar que están normalizadas (por si el archivo aún no lo está)
provincia_coords = {normalize_str(k): v for k, v in _coords_raw.items()}


# ----------------------------- KPIs -----------------------------

@app.route('/kpi/total_ventas')
def total_ventas():
    session = Session()
    total = session.query(func.sum(Venta.Precio)).scalar()
    return jsonify({"total_ventas": int(total or 0)})


@app.route('/kpi/total_devoluciones')
def total_devoluciones():
    session = Session()
    # nº de líneas de venta cuyo pedido tiene devolución
    total = session.query(func.count())\
        .join(Venta.order)\
        .filter(Order.Devolucion == True).scalar()
    return jsonify({"total_devoluciones": int(total or 0)})


@app.route('/kpi/promocion_vs_no/<int:year>')
def promocion_vs_no(year):
    session = Session()
    promo = session.query(func.count())\
        .filter(Venta.CodigoPromocion.isnot(None))\
        .filter(extract('year', Venta.FechaVenta) == year).scalar()
    no_promo = session.query(func.count())\
        .filter(Venta.CodigoPromocion.is_(None))\
        .filter(extract('year', Venta.FechaVenta) == year).scalar()
    return jsonify({"promocion": int(promo or 0), "sin_promocion": int(no_promo or 0)})


@app.route('/kpi/ventas_por_mes/<int:year>')
def ventas_por_mes(year):
    session = Session()
    data = session.query(
        extract('month', Venta.FechaVenta).label('mes'),
        func.sum(Venta.Precio)
    ).filter(extract('year', Venta.FechaVenta) == year)\
     .group_by('mes').all()
    return jsonify([{"mes": int(m), "ventas": float(v or 0)} for m, v in data])


@app.route('/kpi/devoluciones_por_mes/<int:year>')
def devoluciones_por_mes(year):
    meses_es = ["Enero", "Febrero", "Marzo", "Abril", "Mayo", "Junio",
                "Julio", "Agosto", "Septiembre", "Octubre", "Noviembre", "Diciembre"]

    session = Session()
    data = session.query(
        extract('month', Order.FechaDevolucion).label('mes_num'),
        func.count()
    ).join(Venta.order)\
     .filter(Order.Devolucion == True, extract('year', Order.FechaDevolucion) == year)\
     .group_by('mes_num').all()

    resultado = []
    for mes_num, count in data:
        mes_num = int(mes_num)
        mes_nombre = meses_es[mes_num - 1]
        resultado.append({"mes": mes_nombre, "devoluciones": int(count or 0)})

    return jsonify(resultado)


@app.route('/kpi/ventas_por_provincia')
def ventas_por_provincia():
    session = Session()
    data = session.query(
        Customer.Provincia,
        func.sum(Venta.Precio)
    ).join(Venta.order)\
     .join(Order.customer)\
     .group_by(Customer.Provincia).all()

    res = []
    for prov, v in data:
        key = normalize_str(prov)
        coords = provincia_coords.get(key, {})
        res.append({
            "provincia": prov,
            "ventas": float(v or 0),
            "lat": coords.get("lat"),
            "lng": coords.get("lng")
        })
    return jsonify(res)


@app.route('/kpi/ventas_por_marca/<int:year>')
def ventas_por_marca_year(year):
    session = Session()
    data = session.query(
        Product.Marca,
        func.sum(Venta.Precio)
    ).join(Venta.product)\
     .filter(extract('year', Venta.FechaVenta) == year)\
     .group_by(Product.Marca).all()
    return jsonify([{"marca": m, "ventas": float(v or 0)} for m, v in data])


@app.route('/kpi/ventas_por_categoria/<int:year>')
def ventas_por_categoria_year(year):
    session = Session()
    data = session.query(
        Product.CategoriaProducto,
        func.sum(Venta.Precio)
    ).join(Venta.product)\
     .filter(extract('year', Venta.FechaVenta) == year)\
     .group_by(Product.CategoriaProducto).all()
    return jsonify([{"categoria": c, "ventas": float(v or 0)} for c, v in data])


@app.route('/kpi/ventas_por_seccion/<int:year>')
def ventas_por_seccion_year(year):
    session = Session()
    data = session.query(
        Product.Seccion,
        func.sum(Venta.Precio)
    ).join(Venta.product)\
     .filter(extract('year', Venta.FechaVenta) == year)\
     .group_by(Product.Seccion).all()
    return jsonify([{"seccion": s, "ventas": float(v or 0)} for s, v in data])

 # === 1. KPI: Ventas Netas ===
@app.route("/kpi/ventas_netas", methods=["GET"])
def ventas_netas():
    session = Session()
    total = session.query(func.sum(Venta.Precio))\
        .join(Venta.order)\
        .filter(Order.Devolucion == False).scalar()
    return jsonify({"ventas_netas": float(total or 0)})

# === 2. KPI: Ventas con y sin promoción ===
@app.route("/kpi/ventas_con_y_sin_promocion", methods=["GET"])
def ventas_con_y_sin_promocion():
    con_promo = session.query(func.sum(Venta.Precio))\
        .filter(Venta.CodigoPromocion.isnot(None)).scalar() or 0
    sin_promo = session.query(func.sum(Venta.Precio))\
        .filter(Venta.CodigoPromocion.is_(None)).scalar() or 0
    return jsonify({"con_promocion": con_promo, "sin_promocion": sin_promo})


# === 3. KPI: Ventas con vs sin promo por mes ===
@app.route("/kpi/ventas_con_vs_sin_promo_por_mes/<int:year>", methods=["GET"])
def ventas_con_vs_sin_promo_por_mes(year):
    data = session.query(
        extract("month", Venta.FechaVenta).label("mes"),
        func.sum(case((Venta.CodigoPromocion.isnot(None), Venta.Precio), else_=0)).label("con_promo"),
        func.sum(case((Venta.CodigoPromocion.is_(None), Venta.Precio), else_=0)).label("sin_promo")
    ).filter(extract("year", Venta.FechaVenta) == year)\
     .group_by("mes")\
     .order_by("mes").all()

    result = [{"mes": int(mes), "con_promo": float(con_promo or 0), "sin_promo": float(sin_promo or 0)} for mes, con_promo, sin_promo in data]
    return jsonify(result)

 


@app.route('/kpi/devoluciones_por_seccion/<int:year>')
def devoluciones_por_seccion_year(year):
    session = Session()
    data = session.query(
        Product.Seccion,
        func.count()
    ).join(Venta.product)\
     .join(Venta.order)\
     .filter(Order.Devolucion == True)\
     .filter(extract('year', Order.FechaDevolucion) == year)\
     .group_by(Product.Seccion).all()

    return jsonify([{"seccion": s, "devoluciones": int(c or 0)} for s, c in data])



@app.route('/kpi/ticket_medio')
def ticket_medio():
    session = Session()
    total_ventas = session.query(func.sum(Venta.Precio)).scalar() or 0
    num_pedidos = session.query(func.count(distinct(Venta.OrderID))).scalar() or 0
    ticket_medio = (total_ventas / num_pedidos) if num_pedidos else 0
    return jsonify({"ticket_medio": round(ticket_medio, 2)})


@app.route('/kpi/clientes_unicos')
def clientes_unicos():
    session = Session()
    total = session.query(func.count(distinct(Order.CustomerID)))\
        .join(Venta.order).scalar() or 0
    return jsonify({"clientes_unicos": int(total)})

from sqlalchemy import or_

# --- Clientes por Comunidad (por año)
@app.route('/kpi/clientes_por_comunidad/<int:year>')
def clientes_por_comunidad_year(year):
    session = Session()
    data = session.query(
        Customer.ComunidadAutonoma,
        func.count(distinct(Order.CustomerID)).label("clientes")
    ).join(Venta.order) \
     .join(Order.customer) \
     .filter(extract('year', Venta.FechaVenta) == year) \
     .group_by(Customer.ComunidadAutonoma).all()

    return jsonify([{"comunidad": c, "clientes": int(n or 0)} for c, n in data])

@app.route('/clientes_resumen', methods=['GET'])
def clientes_resumen():
    session = Session()
    page = int(request.args.get('page', 1))
    per_page = int(request.args.get('per_page', 10))
    search = request.args.get('search', None)

    query = session.query(Customer)

    # aplicar búsqueda si existe
    if search:
        search_like = f"%{search}%"
        query = query.filter(
            or_(
                Customer.CustomerID.ilike(search_like),
                Customer.Provincia.ilike(search_like),
                Customer.Ciudad.ilike(search_like),
                Customer.CP.ilike(search_like)
            )
        )

    total = query.count()
    clientes = query.limit(per_page).offset((page - 1) * per_page).all()

    data = []
    for c in clientes:
        data.append({
            "customer_id": c.CustomerID,
            "provincia": c.Provincia if c.Provincia else "-",
            "ciudad": c.Ciudad if c.Ciudad else "-",
            "cp": c.CP if c.CP else "-"
        })

    return jsonify({
        "recordsTotal": total,
        "recordsFiltered": total,
        "data": data
    })



@app.route('/kpi/margen_bruto')
def margen_bruto():
    session = Session()
    ingresos = session.query(func.sum(Venta.Precio)).scalar() or 0.0
    costes = session.query(func.sum(Venta.CosteUnitario)).scalar() or 0.0
    margen = ingresos - costes
    return jsonify({
        "ingresos": round(ingresos, 2),
        "costes": round(costes, 2),
        "margen_bruto": round(margen, 2)
    })

@app.route('/kpi/margen_bruto/<int:year>', methods=['GET'])
def margen_bruto_year(year):
    session = Session()
    try:
        ingresos = session.query(func.sum(Venta.Precio))\
            .filter(extract('year', Venta.FechaVenta) == year).scalar() or 0.0

        costes = session.query(func.sum(Venta.CosteUnitario))\
            .filter(extract('year', Venta.FechaVenta) == year).scalar() or 0.0

        margen = ingresos - costes

        return jsonify({
            "ingresos": round(ingresos, 2),
            "costes": round(costes, 2),
            "margen_bruto": round(margen, 2)
        })
    finally:
        session.close()

@app.route('/kpi/ratio_devoluciones')
def ratio_devoluciones():
    session = Session()
    total = session.query(func.count(distinct(Venta.OrderID))).scalar() or 0
    devoluciones = session.query(func.count(distinct(Venta.OrderID)))\
        .join(Venta.order)\
        .filter(Order.Devolucion == True).scalar() or 0
    ratio = (devoluciones / total * 100) if total else 0
    return jsonify({"ratio_devoluciones": round(ratio, 2)})


@app.route('/kpi/porcentaje_con_promocion/<int:year>')
def porcentaje_con_promocion(year):
    session = Session()
    total = session.query(func.count(Venta.OrderID))\
        .filter(extract('year', Venta.FechaVenta) == year).scalar() or 0
    promo = session.query(func.count(Venta.OrderID))\
        .filter(Venta.CodigoPromocion.isnot(None))\
        .filter(extract('year', Venta.FechaVenta) == year).scalar() or 0
    porcentaje = (promo / total * 100) if total > 0 else 0
    return jsonify({"porcentaje_con_promocion": round(porcentaje, 2)})


@app.route('/kpi/ventas_interanuales')
def ventas_interanuales():
    session = Session()
    data = session.query(
        extract('year', Venta.FechaVenta).label('anio'),
        func.sum(Venta.Precio)
    ).group_by('anio').all()

    result = [{"año": int(a), "ventas": float(v or 0)} for a, v in data]
    return app.response_class(
        response=json.dumps(result, ensure_ascii=False),
        mimetype="application/json"
    )


@app.route('/kpi/ventas_por_dia_semana/<int:year>')
def ventas_por_dia_semana(year):
    dias_es = ["Lunes", "Martes", "Miércoles", "Jueves", "Viernes", "Sábado", "Domingo"]

    session = Session()
    data = session.query(
        extract('dow', Venta.FechaVenta).label('dia_semana'),
        func.sum(Venta.Precio)
    ).filter(extract('year', Venta.FechaVenta) == year)\
     .group_by('dia_semana').all()

    result = [{"dia": dias_es[int(d)], "ventas": float(v or 0)} for d, v in data]

    return app.response_class(
        response=json.dumps(result, ensure_ascii=False),
        mimetype="application/json"
    )


@app.route('/kpi/ventas_por_franja/<int:year>')
def ventas_por_franja(year):
    session = Session()
    data = session.query(
        extract('hour', Order.OrderDateTime).label('hora'),
        func.sum(Venta.Precio)
    ).join(Venta.order)\
     .filter(extract('year', Venta.FechaVenta) == year)\
     .group_by('hora').all()

    franjas = {"mañana": 0.0, "tarde": 0.0, "noche": 0.0}
    for hora, ventas in data:
        h = int(hora)
        if 6 <= h < 14:
            franjas["mañana"] += float(ventas or 0)
        elif 14 <= h < 22:
            franjas["tarde"] += float(ventas or 0)
        else:
            franjas["noche"] += float(ventas or 0)

    result = [{"franja": f, "ventas": round(v, 2)} for f, v in franjas.items()]

    return app.response_class(
        response=json.dumps(result, ensure_ascii=False),
        mimetype="application/json"
    )


@app.route('/kpi/ventas_promo_vs_no/<int:year>')
def ventas_promo_vs_no(year):
    session = Session()
    data = session.query(
        extract('month', Venta.FechaVenta).label('mes'),
        func.sum(case((Venta.CodigoPromocion.isnot(None), Venta.Precio), else_=0)).label("con_promo"),
        func.sum(case((Venta.CodigoPromocion.is_(None), Venta.Precio), else_=0)).label("sin_promo")
    ).filter(extract('year', Venta.FechaVenta) == year)\
     .group_by('mes').all()

    return jsonify([
        {"mes": int(m), "ventas_con_promo": float(cp or 0), "ventas_sin_promo": float(sp or 0)}
        for m, cp, sp in data
    ])


@app.route('/kpi/clientes_nuevos_vs_recurrentes/<int:year>')
def clientes_nuevos_vs_recurrentes(year):
    session = Session()
    # primer año de compra por cliente (derivado de la fecha de venta)
    subq = session.query(
        Order.CustomerID.label("cid"),
        func.min(extract('year', Venta.FechaVenta)).label('primer_anio')
    ).join(Venta.order).group_by(Order.CustomerID).subquery()

    data = session.query(
        func.count().filter(subq.c.primer_anio == year).label("nuevos"),
        func.count().filter(subq.c.primer_anio < year).label("recurrentes")
    ).first()

    return jsonify({
        "clientes_nuevos": int((data.nuevos or 0)),
        "clientes_recurrentes": int((data.recurrentes or 0))
    })


@app.route('/kpi/frecuencia_promedio/<int:year>')
def frecuencia_promedio(year):
    session = Session()
    data = session.query(
        Order.CustomerID,
        func.count(distinct(Venta.OrderID)).label("num_pedidos")
    ).join(Venta.order)\
     .filter(extract('year', Venta.FechaVenta) == year)\
     .group_by(Order.CustomerID).all()

    if not data:
        return jsonify({"frecuencia_promedio": 0})

    promedio = sum(d.num_pedidos for d in data) / len(data)
    return jsonify({"frecuencia_promedio": round(float(promedio or 0), 2)})


@app.route('/kpi/ticket_medio_por_cliente/<int:year>')
def ticket_medio_por_cliente(year):
    session = Session()
    data = session.query(
        Order.CustomerID,
        (func.sum(Venta.Precio) / func.count(distinct(Venta.OrderID))).label("ticket_medio")
    ).join(Venta.order)\
     .filter(extract('year', Venta.FechaVenta) == year)\
     .group_by(Order.CustomerID).all()

    return jsonify([
        {"cliente": c, "ticket_medio": round(float(tm or 0), 2)} for c, tm in data
    ])


@app.route('/kpi/clv_estimado')
def clv_estimado():
    session = Session()
    data = session.query(
        Order.CustomerID,
        func.sum(Venta.Precio).label("total_gastado"),
        func.count(distinct(Venta.OrderID)).label("num_pedidos")
    ).join(Venta.order)\
     .group_by(Order.CustomerID).all()

    result = []
    for cliente, gastado, pedidos in data:
        frecuencia = pedidos or 1
        ticket_medio = (gastado or 0) / frecuencia
        clv = ticket_medio * frecuencia  # simplificado
        result.append({"cliente": cliente, "clv_estimado": round(float(clv or 0), 2)})

    return jsonify(result)


@app.route('/kpi/clientes_por_provincia')
def clientes_por_provincia():
    session = Session()
    data = session.query(
        Customer.Provincia,
        func.count(distinct(Order.CustomerID))
    ).join(Venta.order)\
     .join(Order.customer)\
     .group_by(Customer.Provincia).all()

    return jsonify([{"provincia": p, "clientes": int(c or 0)} for p, c in data])


@app.route('/kpi/clientes_por_seccion')
def clientes_por_seccion():
    session = Session()
    data = session.query(
        Product.Seccion,
        func.count(distinct(Order.CustomerID))
    ).join(Venta.product)\
     .join(Venta.order)\
     .group_by(Product.Seccion).all()

    return jsonify([{"seccion": s, "clientes": int(c or 0)} for s, c in data])


@app.route('/kpi/top_productos/<int:year>')
def top_productos_year(year):
    session = Session()
    data = session.query(
        Product.Nombre,
        func.sum(Venta.VolumenVenta).label("cantidad")
    ).join(Venta.product)\
     .filter(extract('year', Venta.FechaVenta) == year)\
     .group_by(Product.Nombre)\
     .order_by(func.sum(Venta.VolumenVenta).desc())\
     .limit(10).all()

    session.close()
    return jsonify([
        {"producto": p, "cantidad": int(c or 0)} for p, c in data
    ])


@app.route('/kpi/productos_mas_devueltos/<int:year>')
def productos_mas_devueltos_year(year):
    session = Session()
    data = session.query(
        Product.Nombre,
        func.count().label("devoluciones")
    ).join(Venta.product)\
     .join(Venta.order)\
     .filter(Order.Devolucion == True)\
     .filter(extract('year', Order.FechaDevolucion) == year)\
     .group_by(Product.Nombre)\
     .order_by(func.count().desc())\
     .limit(10).all()

    session.close()
    return jsonify([
        {"producto": p, "devoluciones": int(d or 0)} for p, d in data
    ])


@app.route('/kpi/rentabilidad_categoria/<int:year>')
def rentabilidad_categoria_year(year):
    session = Session()
    data = session.query(
        Product.CategoriaProducto,
        (func.sum(Venta.Precio) - func.sum(Venta.CosteUnitario)).label("rentabilidad")
    ).join(Venta.product)\
     .filter(extract('year', Venta.FechaVenta) == year)\
     .group_by(Product.CategoriaProducto).all()

    session.close()
    return jsonify([
        {"categoria": c, "rentabilidad": float(r or 0)} for c, r in data
    ])



@app.route('/kpi/ventas_por_comunidad')
def ventas_por_comunidad():
    session = Session()
    data = session.query(
        Customer.ComunidadAutonoma,
        func.sum(Venta.Precio).label("total_ventas")
    ).join(Venta.order)\
     .join(Order.customer)\
     .group_by(Customer.ComunidadAutonoma).all()

    return jsonify([
        {"comunidad": c, "ventas": float(v or 0)} for c, v in data
    ])


@app.route('/kpi/ventas_vs_devoluciones_provincia/<int:year>')
def ventas_vs_devoluciones_provincia_year(year):
    session = Session()
    data = session.query(
        Customer.Provincia,
        func.sum(Venta.Precio).label("ventas"),
        func.sum(case((Order.Devolucion == True, Venta.Precio), else_=0)).label("devoluciones")
    ).join(Venta.order)\
     .join(Order.customer)\
     .filter(extract('year', Venta.FechaVenta) == year)\
     .group_by(Customer.Provincia).all()

    return jsonify([
        {
            "provincia": p,
            "ventas": float(v or 0),
            "devoluciones": float(d or 0)
        } for p, v, d in data
    ])


@app.route('/kpi/ventas_vs_devoluciones_comunidad/<int:year>')
def ventas_vs_devoluciones_comunidad_year(year):
    session = Session()
    data = session.query(
        Customer.ComunidadAutonoma,
        func.sum(Venta.Precio).label("ventas"),
        func.sum(case((Order.Devolucion == True, Venta.Precio), else_=0)).label("devoluciones")
    ).join(Venta.order)\
     .join(Order.customer)\
     .filter(extract('year', Venta.FechaVenta) == year)\
     .group_by(Customer.ComunidadAutonoma).all()

    session.close()
    return jsonify([
        {
            "comunidad": c,
            "ventas": float(v or 0),
            "devoluciones": float(d or 0)
        } for c, v, d in data
    ])


@app.route('/kpi/rotacion_inventario_producto')
def rotacion_inventario_producto():
    session = Session()
    data = session.query(
        Venta.ProductID,
        (func.sum(Venta.VolumenVenta) / func.avg(Venta.StockInicialPeriodo)).label("rotacion")
    ).group_by(Venta.ProductID).all()

    return jsonify([
        {"producto": p, "rotacion": round(float(r or 0), 2)} for p, r in data
    ])


@app.route('/kpi/rotacion_inventario_categoria/<int:year>')
def rotacion_inventario_categoria_year(year):
    session = Session()
    data = session.query(
        Product.CategoriaProducto,
        (func.sum(Venta.VolumenVenta) / func.avg(Venta.StockInicialPeriodo)).label("rotacion")
    ).join(Venta.product)\
     .filter(extract('year', Venta.FechaVenta) == year)\
     .group_by(Product.CategoriaProducto).all()

    return jsonify([
        {"categoria": c, "rotacion": round(float(r or 0), 2)} for c, r in data
    ])

@app.route('/kpi/dias_promedio_inventario')
def dias_promedio_inventario():
    session = Session()
    data = session.query(
        Venta.ProductID,
        (func.avg((Venta.StockInicialPeriodo + Venta.StockFinalPeriodo) / 2.0) /
         func.avg(Venta.VolumenVenta)).label("dias_inventario")
    ).group_by(Venta.ProductID).all()

    return jsonify([
        {"producto": p, "dias_inventario": round(float(d or 0), 2)} for p, d in data
    ])


@app.route('/kpi/ruptura_stock')
def ruptura_stock():
    session = Session()
    total = session.query(func.count(distinct(Venta.ProductID))).scalar() or 0
    ruptura = session.query(func.count(distinct(Venta.ProductID)))\
        .filter(Venta.StockFinalPeriodo == 0).scalar() or 0
    porcentaje = (ruptura / total * 100) if total else 0
    return jsonify({"ruptura_stock_%": round(porcentaje, 2)})


@app.route('/kpi/ratio_conversion_promos/<int:year>')
def ratio_conversion_promos(year):
    session = Session()
    total = session.query(func.count(distinct(Venta.OrderID)))\
        .filter(extract('year', Venta.FechaVenta) == year).scalar() or 0
    promos = session.query(func.count(distinct(Venta.OrderID)))\
        .filter(Venta.CodigoPromocion.isnot(None))\
        .filter(extract('year', Venta.FechaVenta) == year).scalar() or 0
    ratio = (promos / total * 100) if total else 0
    return jsonify({"ratio_conversion_promos_%": round(ratio, 2)})



@app.route('/kpi/evolucion_promos/<int:year>')
def evolucion_promos(year):
    session = Session()
    data = session.query(
        extract('month', Venta.FechaVenta).label('mes'),
        func.sum(Venta.Precio).label("total_promos")
    ).filter(
        extract('year', Venta.FechaVenta) == year,
        Venta.CodigoPromocion.isnot(None)
    ).group_by('mes').all()

    return jsonify([
        {"mes": int(m), "ventas_promos": float(t or 0)} for m, t in data
    ])



@app.route("/kpi/rentabilidad_promos/<int:year>")
def rentabilidad_promos(year):
    session = Session()

    # Ingresos de ventas con promoción
    ingresos = session.query(func.sum(Venta.Precio))\
        .filter(extract('year', Venta.FechaVenta) == year)\
        .filter(Venta.promotion != None).scalar() or 0

    # Costes de esas ventas
    costes = session.query(func.sum(Venta.CosteUnitario))\
        .filter(extract('year', Venta.FechaVenta) == year)\
        .filter(Venta.promotion != None).scalar() or 0

    # Rentabilidad = ingresos - costes
    rentabilidad = ingresos - costes

    return jsonify({
        "ingresos_promos": float(ingresos),
        "costes_promos": float(costes),
        "rentabilidad_promos": float(rentabilidad)
    })



from dict_to_json import (
    customer_to_dict, order_to_dict, product_to_dict,
    promotion_to_dict, venta_to_dict
)


# ----------------------------- Utils -----------------------------
def paginate(query, page, per_page=10):
    """Aplica paginación a una consulta SQLAlchemy."""
    return query.limit(per_page).offset((page - 1) * per_page).all()

def _coerce_value_for_column(column, value):
    """Convierte strings a tipos Python según el tipo de columna (Bool, Int, Float, Date, DateTime)."""
    try:
        from sqlalchemy import Boolean, Integer, Float, Date, DateTime
        import datetime as _dt
        coltype = getattr(column.type, 'python_type', None)
        if value is None:
            return None
        # Si viene como lista (param repetido): devolvemos lista de valores convertidos
        if isinstance(value, (list, tuple)):
            return [_coerce_value_for_column(column, v) for v in value]
        # Si ya no es string, devuélvelo tal cual
        if not isinstance(value, str):
            return value

        v = value.strip()
        # booleanos
        if isinstance(getattr(column.type, 'impl', column.type), Boolean) or (coltype is bool):
            if v.lower() in ('true','1','t','yes','y','si','sí'):
                return True
            if v.lower() in ('false','0','f','no','n'):
                return False
        # numéricos
        if isinstance(getattr(column.type, 'impl', column.type), Integer) or (coltype is int):
            return int(v)
        if isinstance(getattr(column.type, 'impl', column.type), Float) or (coltype is float):
            return float(v)
        # fechas
        if isinstance(getattr(column.type, 'impl', column.type), Date) or (coltype is __import__('datetime').date):
            return _dt.date.fromisoformat(v)
        if isinstance(getattr(column.type, 'impl', column.type), DateTime) or (coltype is __import__('datetime').datetime):
            # Soporta 'YYYY-MM-DD' o ISO completo
            try:
                return _dt.datetime.fromisoformat(v)
            except ValueError:
                return _dt.datetime.fromisoformat(v + "T00:00:00")
        # por defecto, string
        return v
    except Exception:
        return value


def apply_filters(query, model, args):
    """Aplica filtros dinámicos a una consulta basándose en parámetros de la URL y/o JSON.
       Soporta 'null'/'none' (IS NULL) y '!null' (IS NOT NULL).
       Si la columna es de tipo String:
         - 'null'/'none' también iguala a cadena vacía "" (muchos CSV guardan vacíos en vez de NULL).
         - '!null' excluye NULL y cadenas vacías.
       También convierte tipos: booleans, ints, floats, date, datetime.
    """
    from flask import request
    from sqlalchemy import or_, and_
    from sqlalchemy import String as SAString
    filters = {}

    # 1) Construir dict de filtros (query params tienen prioridad sobre JSON body)
    if request.args:
        for key in request.args.keys():
            vals = request.args.getlist(key)
            filters[key] = vals if len(vals) > 1 else request.args.get(key)
    elif request.is_json and isinstance(request.get_json(silent=True), dict):
        filters = request.get_json(silent=True) or {}

    # 2) Helpers
    def _is_null_token(val):
        return isinstance(val, str) and val.strip().lower() in ("null", "none")

    def _is_not_null_token(val):
        return isinstance(val, str) and val.strip().lower() == "!null"

    # 3) Recorrer filtros
    for key, value in list(filters.items()):
        if key == "page" or not hasattr(model, key):
            continue

        column = getattr(model, key)
        coltype = getattr(column.type, 'python_type', None)
        is_string_col = isinstance(getattr(column.type, 'impl', column.type), SAString)

        # Listas -> combinar condiciones (IN + null / !null)
        if isinstance(value, (list, tuple)):
            has_null = any(_is_null_token(v) for v in value)
            has_not_null = any(_is_not_null_token(v) for v in value)
            others = [v for v in value if not _is_null_token(v) and not _is_not_null_token(v)]
            conds = []

            if has_null:
                if is_string_col:
                    conds.append(or_(column.is_(None), column == ""))
                else:
                    conds.append(column.is_(None))
            if has_not_null:
                if is_string_col:
                    conds.append(and_(column.isnot(None), column != ""))
                else:
                    conds.append(column.isnot(None))
            if others:
                coerced = [_coerce_value_for_column(column, v) for v in others]
                conds.append(column.in_(coerced))

            if conds:
                query = query.filter(or_(*conds))
            continue

        # Valores simples
        if value is None or _is_null_token(value):
            query = query.filter(or_(column.is_(None), column == "")) if is_string_col else query.filter(column.is_(None))
            continue

        if _is_not_null_token(value):
            query = query.filter(and_(column.isnot(None), column != "")) if is_string_col else query.filter(column.isnot(None))
            continue

        coerced = _coerce_value_for_column(column, value)
        query = query.filter(column == coerced)

    return query
# ----------------------------- CRUD con filtros + paginación -----------------------------

# ----- CUSTOMERS -----
@app.route('/customers', methods=['GET', 'POST'])
def customers():
    session = Session()
    if request.method == 'GET':
        page = int(request.args.get('page', 1))
        query = session.query(Customer)
        query = apply_filters(query, Customer, request.args)
        customers = paginate(query, page)
        return jsonify([customer_to_dict(c) for c in customers])
    elif request.method == 'POST':
        data = request.json
        new_c = Customer(**data)
        session.add(new_c)
        session.commit()
        return jsonify(customer_to_dict(new_c)), 201

@app.route('/customers/<id>', methods=['GET', 'PUT', 'DELETE'])
def customer_detail(id):
    session = Session()
    c = session.get(Customer, id)
    if not c:
        return jsonify({"error": "Customer not found"}), 404
    if request.method == 'GET':
        return jsonify(customer_to_dict(c))
    elif request.method == 'PUT':
        for k, v in request.json.items():
            setattr(c, k, v)
        session.commit()
        return jsonify(customer_to_dict(c))
    elif request.method == 'DELETE':
        session.delete(c)
        session.commit()
        return jsonify({"deleted": id})
        


# ----- ORDERS -----
@app.route('/orders', methods=['GET', 'POST'])
def orders():
    session = Session()
    if request.method == 'GET':
        page = int(request.args.get('page', 1))
        query = session.query(Order)
        query = apply_filters(query, Order, request.args)
        orders = paginate(query, page)
        return jsonify([order_to_dict(o) for o in orders])
    elif request.method == 'POST':
        data = request.json
        new_o = Order(**data)
        session.add(new_o)
        session.commit()
        return jsonify(order_to_dict(new_o)), 201

@app.route('/orders/<id>', methods=['GET', 'PUT', 'DELETE'])
def order_detail(id):
    session = Session()
    o = session.get(Order, id)
    if not o:
        return jsonify({"error": "Order not found"}), 404
    if request.method == 'GET':
        return jsonify(order_to_dict(o))
    elif request.method == 'PUT':
        for k, v in request.json.items():
            setattr(o, k, v)
        session.commit()
        return jsonify(order_to_dict(o))
    elif request.method == 'DELETE':
        session.delete(o)
        session.commit()
        return jsonify({"deleted": id})


# ----- PRODUCTS -----
@app.route('/products', methods=['GET', 'POST'])
def products():
    session = Session()
    if request.method == 'GET':
        page = int(request.args.get('page', 1))
        query = session.query(Product)
        query = apply_filters(query, Product, request.args)
        products = paginate(query, page)
        return jsonify([product_to_dict(p) for p in products])
    elif request.method == 'POST':
        data = request.json
        new_p = Product(**data)
        session.add(new_p)
        session.commit()
        return jsonify(product_to_dict(new_p)), 201

@app.route('/products/<id>', methods=['GET', 'PUT', 'DELETE'])
def product_detail(id):
    session = Session()
    p = session.get(Product, id)
    if not p:
        return jsonify({"error": "Product not found"}), 404
    if request.method == 'GET':
        return jsonify(product_to_dict(p))
    elif request.method == 'PUT':
        for k, v in request.json.items():
            setattr(p, k, v)
        session.commit()
        return jsonify(product_to_dict(p))
    elif request.method == 'DELETE':
        session.delete(p)
        session.commit()
        return jsonify({"deleted": id})


# ----- PROMOTIONS -----
@app.route('/promotions', methods=['GET', 'POST'])
def promotions():
    session = Session()
    if request.method == 'GET':
        page = int(request.args.get('page', 1))
        query = session.query(Promotion)
        query = apply_filters(query, Promotion, request.args)
        promotions = paginate(query, page)
        return jsonify([promotion_to_dict(pr) for pr in promotions])
    elif request.method == 'POST':
        data = request.json
        new_pr = Promotion(**data)
        session.add(new_pr)
        session.commit()
        return jsonify(promotion_to_dict(new_pr)), 201

@app.route('/promotions/<id>', methods=['GET', 'PUT', 'DELETE'])
def promotion_detail(id):
    session = Session()
    pr = session.get(Promotion, id)
    if not pr:
        return jsonify({"error": "Promotion not found"}), 404
    if request.method == 'GET':
        return jsonify(promotion_to_dict(pr))
    elif request.method == 'PUT':
        for k, v in request.json.items():
            setattr(pr, k, v)
        session.commit()
        return jsonify(promotion_to_dict(pr))
    elif request.method == 'DELETE':
        session.delete(pr)
        session.commit()
        return jsonify({"deleted": id})


# ----- VENTAS ----
@app.route('/ventas', methods=['GET', 'POST'])
def ventas():
    session = Session()
    if request.method == 'GET':
        # Paginación
        page = int(request.args.get('page', 1))
        per_page = int(request.args.get('per_page', 10))

        # JOIN correcto: Venta -> Order -> Customer
        query = (
            session.query(
                Venta,
                Order.Devolucion.label('devolucion'),
                Customer.Provincia.label('provincia')
            )
            .join(Order, Venta.OrderID == Order.OrderID)
            .join(Customer, Order.CustomerID == Customer.CustomerID)
        )

        # Filtros (sobre columnas de Venta)
        query = apply_filters(query, Venta, request.args)

        # Total antes de paginar
        total = query.count()

        # Página solicitada
        rows = query.limit(per_page).offset((page - 1) * per_page).all()

        # Serialización segura para DataTables
        data = []
        for v, devolucion, provincia in rows:
            item = venta_to_dict(v)  # tu dict base de Venta
            # Normaliza tipos
            item["Devolucion"] = bool(devolucion) if devolucion is not None else False
            item["Provincia"] = provincia if provincia else "-"
            if item.get("Precio") is not None:
                try:
                    item["Precio"] = float(item["Precio"])
                except Exception:
                    pass
            if item.get("FechaVenta"):
                item["FechaVenta"] = str(item["FechaVenta"])
            data.append(item)

        # Formato que DataTables (serverSide) espera
        return jsonify({
            "recordsTotal": total,
            "recordsFiltered": total,
            "data": data
        })

    elif request.method == 'POST':
        data = request.json
        new_v = Venta(**data)
        session.add(new_v)
        session.commit()
        return jsonify(venta_to_dict(new_v)), 201


@app.route('/ventas/<int:id>', methods=['GET', 'PUT', 'DELETE'])
def venta_detail(id):
    session = Session()
    v = session.get(Venta, id)
    if not v:
        return jsonify({"error": "Venta not found"}), 404
    if request.method == 'GET':
        return jsonify(venta_to_dict(v))
    elif request.method == 'PUT':
        for k, val in request.json.items():
            setattr(v, k, val)
        session.commit()
        return jsonify(venta_to_dict(v))
    elif request.method == 'DELETE':
        session.delete(v)
        session.commit()
        return jsonify({"deleted": id})

@app.route("/kpi/ventas_resumen_anual/<int:year>")
def ventas_resumen_anual(year):
    session = Session()
    result = session.query(
        func.count(Venta.ProductID).label('cantidad'),
        func.sum(Venta.Precio).label('importe')
    ).filter(extract('year', Venta.FechaVenta) == year).first()

    return jsonify({
        "cantidad": int(result.cantidad or 0),
        "importe": float(result.importe or 0)
    })

@app.route("/kpi/ventas_resumen_mensual/<int:year>/<int:mes>")
def ventas_resumen_mensual(year, mes):
    session = Session()
    result = session.query(
        func.count(Venta.ProductID).label('cantidad'),
        func.sum(Venta.Precio).label('importe')
    ).filter(extract('year', Venta.FechaVenta) == year)\
     .filter(extract('month', Venta.FechaVenta) == mes).first()

    return jsonify({
        "cantidad": int(result.cantidad or 0),
        "importe": float(result.importe or 0)
    })

