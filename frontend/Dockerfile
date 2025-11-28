FROM node:20-alpine

WORKDIR /app

# Dependencies installieren
COPY package.json package-lock.json ./
RUN npm install

# Alle Dateien kopieren
COPY . .

EXPOSE 5173

# Vite Dev Server mit Host 0.0.0.0 für Docker
CMD ["npm", "run", "dev", "--", "--host", "0.0.0.0"]
