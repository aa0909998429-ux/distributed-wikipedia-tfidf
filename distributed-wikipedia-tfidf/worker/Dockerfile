FROM python:3.11-slim

WORKDIR /app

RUN apt-get update && apt-get install -y --no-install-recommends \
    gcc \
    procps \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

# Pre-download jieba dictionary to avoid first-run delay
RUN python -c "import jieba; jieba.initialize()"

COPY app.py .

RUN mkdir -p /share && chmod 777 /share

CMD ["python", "-u", "app.py"]
