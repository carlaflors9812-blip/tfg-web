from sqlalchemy import Column, Integer, String, Float, Date, DateTime, Boolean, ForeignKey
from sqlalchemy.orm import declarative_base, relationship

Base = declarative_base()

class Customer(Base):
    __tablename__ = "customers"
    CustomerID = Column(String, primary_key=True)
    CP = Column(String)
    Ciudad = Column(String)
    Provincia = Column(String)
    ComunidadAutonoma = Column(String)
    orders = relationship("Order", back_populates="customer")

class Order(Base):
    __tablename__ = "orders"
    OrderID = Column(String, primary_key=True)
    CustomerID = Column(String, ForeignKey("customers.CustomerID"))
    OrderDateTime = Column(DateTime)
    Devolucion = Column(Boolean)
    FechaDevolucion = Column(Date)
    customer = relationship("Customer", back_populates="orders")
    ventas = relationship("Venta", back_populates="order")

class Product(Base):
    __tablename__ = "products"
    ProductID = Column(String, primary_key=True)
    Nombre = Column(String)
    Marca = Column(String)
    CategoriaProducto = Column(String)
    Seccion = Column(String)
    Temporada = Column(String)
    PosicionEnTienda = Column(String)
    ventas = relationship("Venta", back_populates="product")

class Promotion(Base):
    __tablename__ = "promotions"
    CodigoPromocion = Column(String, primary_key=True)
    TipoPromocion = Column(String)
    ValorPromocion = Column(Float)
    ventas = relationship("Venta", back_populates="promotion")

class Venta(Base):
    __tablename__ = "ventas"
    VentaID = Column(Integer, primary_key=True, autoincrement=True)
    OrderID = Column(String, ForeignKey("orders.OrderID"))
    ProductID = Column(String, ForeignKey("products.ProductID"))
    CodigoPromocion = Column(String, ForeignKey("promotions.CodigoPromocion"), nullable=True)
    FechaVenta = Column(Date)
    VolumenVenta = Column(Integer)
    Precio = Column(Float)
    PrecioPromocion = Column(Float)
    CosteUnitario = Column(Float)
    StockInicialPeriodo = Column(Integer)
    StockFinalPeriodo = Column(Integer)

    order = relationship("Order", back_populates="ventas")
    product = relationship("Product", back_populates="ventas")
    promotion = relationship("Promotion", back_populates="ventas")
