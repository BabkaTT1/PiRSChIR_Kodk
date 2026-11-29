from sqlalchemy import Column, Integer, String, Text, DECIMAL, TIMESTAMP, ForeignKey
from sqlalchemy.orm import relationship
from sqlalchemy.sql import func
from .database import Base

class Category(Base):
    __tablename__ = "categories"

    id = Column(Integer, primary_key=True, index=True)
    name = Column(String(100), nullable=False)
    description = Column(Text)
    created_at = Column(TIMESTAMP, server_default=func.now())

    models = relationship("Model3D", back_populates="category", cascade="all, delete-orphan")

class Model3D(Base):
    __tablename__ = "models_3d"

    id = Column(Integer, primary_key=True, index=True)
    category_id = Column(Integer, ForeignKey("categories.id", ondelete="CASCADE"), nullable=False)
    title = Column(String(200), nullable=False)
    format = Column(String(20), nullable=False)
    polygon_count = Column(Integer, default=0)
    texture_resolution = Column(String(20))
    file_size_mb = Column(DECIMAL(10, 2))
    created_at = Column(TIMESTAMP, server_default=func.now())

    category = relationship("Category", back_populates="models")