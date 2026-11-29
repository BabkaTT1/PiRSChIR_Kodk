from pydantic import BaseModel
from datetime import datetime
from typing import Optional, List

class Model3DBase(BaseModel):
    title: str
    format: str
    polygon_count: Optional[int] = 0
    texture_resolution: Optional[str] = None
    file_size_mb: Optional[float] = None

class Model3DCreate(Model3DBase):
    category_id: int

class Model3DResponse(Model3DBase):
    id: int
    category_id: int
    created_at: datetime

    class Config:
        from_attributes = True

class CategoryBase(BaseModel):
    name: str
    description: Optional[str] = None

class CategoryCreate(CategoryBase):
    pass

class CategoryResponse(CategoryBase):
    id: int
    created_at: datetime
    models: List[Model3DResponse] = []

    class Config:
        from_attributes = True