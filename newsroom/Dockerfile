FROM python:3.13-slim
WORKDIR /app
COPY pyproject.toml ./
COPY kosvix_newsroom ./kosvix_newsroom
RUN pip install --no-cache-dir .
RUN useradd --create-home --uid 10001 kosvix && mkdir -p /app/data && chown -R kosvix:kosvix /app
USER kosvix
CMD ["kosvix-newsroom", "scheduler"]
