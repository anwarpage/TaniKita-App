FROM python:3.11-slim

WORKDIR /app

COPY requirements.txt ./
RUN pip install --no-cache-dir -r requirements.txt

COPY app.py delivery_model.py recommender_model.py train.py evaluate.py fetch_kaggle_dataset.py ./

RUN mkdir -p /app/models /app/datasets

ENV PYTHONUNBUFFERED=1
ENV ML_MODEL_DIR=/app/models

EXPOSE 8001

HEALTHCHECK --interval=30s --timeout=3s --start-period=20s --retries=3 \
    CMD python -c "import urllib.request; urllib.request.urlopen('http://127.0.0.1:8001/health', timeout=2)"

CMD ["uvicorn", "app:app", "--host", "0.0.0.0", "--port", "8001"]
