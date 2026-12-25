FROM oven/bun:1-alpine

WORKDIR /app

COPY package.json ./
RUN bun install --production

COPY server.ts ./

RUN mkdir -p /data

ENV DB_PATH=/data/storage.db

EXPOSE 8083

CMD ["bun", "run", "server.ts"]
