def customer_to_dict(c):
    return {
        "CustomerID": c.CustomerID,
        "CP": c.CP,
        "Ciudad": c.Ciudad,
        "Provincia": c.Provincia,
        "ComunidadAutonoma": c.ComunidadAutonoma
    }

def order_to_dict(o):
    return {
        "OrderID": o.OrderID,
        "CustomerID": o.CustomerID,
        "OrderDateTime": o.OrderDateTime.isoformat() if o.OrderDateTime else None,
        "Devolucion": True if o.Devolucion == 1 else False,
        "FechaDevolucion": o.FechaDevolucion.isoformat() if o.FechaDevolucion else None
    }

def product_to_dict(p):
    return {
        "ProductID": p.ProductID,
        "Nombre": p.Nombre,
        "Marca": p.Marca,
        "CategoriaProducto": p.CategoriaProducto,
        "Seccion": p.Seccion,
        "Temporada": p.Temporada,
        "PosicionEnTienda": p.PosicionEnTienda
    }

def promotion_to_dict(pr):
    return {
        "CodigoPromocion": pr.CodigoPromocion,
        "TipoPromocion": pr.TipoPromocion,
        "ValorPromocion": pr.ValorPromocion
    }

def venta_to_dict(v):
    return {
        "VentaID": v.VentaID,
        "OrderID": v.OrderID,
        "ProductID": v.ProductID,
        "CodigoPromocion": v.CodigoPromocion,
        "FechaVenta": v.FechaVenta.isoformat() if v.FechaVenta else None,
        "VolumenVenta": v.VolumenVenta,
        "Precio": v.Precio,
        "PrecioPromocion": v.PrecioPromocion,
        "CosteUnitario": v.CosteUnitario,
        "StockInicialPeriodo": v.StockInicialPeriodo,
        "StockFinalPeriodo": v.StockFinalPeriodo
    }
