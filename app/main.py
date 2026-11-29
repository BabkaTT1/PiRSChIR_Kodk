from fastapi import FastAPI, Depends, HTTPException, status
from sqlalchemy.orm import Session
from typing import List
from . import models, schemas
from .database import engine, get_db

# Создаем таблицы, если их нет (хотя init.sql уже это делает)
models.Base.metadata.create_all(bind=engine)

app = FastAPI(title="3D Catalog API")

# --- Категории ---
@app.get("/api/categories.php", response_model=List[schemas.CategoryResponse])
def get_categories(db: Session = Depends(get_db)):
    return db.query(models.Category).all()

@app.get("/api/categories.php/{category_id}", response_model=schemas.CategoryResponse)
def get_category(category_id: int, db: Session = Depends(get_db)):
    category = db.query(models.Category).filter(models.Category.id == category_id).first()
    if not category:
        raise HTTPException(status_code=404, detail="Category not found")
    return category

@app.post("/api/categories.php", response_model=schemas.CategoryResponse, status_code=201)
def create_category(category: schemas.CategoryCreate, db: Session = Depends(get_db)):
    db_category = models.Category(**category.model_dump())
    db.add(db_category)
    db.commit()
    db.refresh(db_category)
    return db_category

# --- 3D Модели ---
@app.get("/api/orders.php", response_model=List[schemas.Model3DResponse])
def get_models(id: int = None, db: Session = Depends(get_db)):
    # Сохраняем стиль из задания: /api/orders.php?id=3
    if id:
        model = db.query(models.Model3D).filter(models.Model3D.id == id).first()
        if not model:
            raise HTTPException(status_code=404, detail="Model not found")
        return [model]
    return db.query(models.Model3D).all()

@app.post("/api/orders.php", response_model=schemas.Model3DResponse, status_code=201)
def create_model(model: schemas.Model3DCreate, db: Session = Depends(get_db)):
    # Проверка существования категории
    category = db.query(models.Category).filter(models.Category.id == model.category_id).first()
    if not category:
        raise HTTPException(status_code=400, detail="Category not found")
    
    db_model = models.Model3D(**model.model_dump())
    db.add(db_model)
    db.commit()
    db.refresh(db_model)
    return db_model

@app.put("/api/orders.php/{model_id}", response_model=schemas.Model3DResponse)
def update_model(model_id: int, model_update: schemas.Model3DCreate, db: Session = Depends(get_db)):
    db_model = db.query(models.Model3D).filter(models.Model3D.id == model_id).first()
    if not db_model:
        raise HTTPException(status_code=404, detail="Model not found")
    
    for key, value in model_update.model_dump().items():
        setattr(db_model, key, value)
    
    db.commit()
    db.refresh(db_model)
    return db_model

@app.delete("/api/orders.php/{model_id}", status_code=204)
def delete_model(model_id: int, db: Session = Depends(get_db)):
    db_model = db.query(models.Model3D).filter(models.Model3D.id == model_id).first()
    if not db_model:
        raise HTTPException(status_code=404, detail="Model not found")
    
    db.delete(db_model)
    db.commit()
    return None