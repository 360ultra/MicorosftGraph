# Firebase Automation Platform (Production Ready)

A professional-grade, horizontally scalable platform for managing multiple Firebase projects across various Google accounts. It automates high-volume authentication workflows while intelligently balancing load and quotas.

## **🚀 Key Features**

- **Multi-Account & Multi-Project Pool**: Manage projects from different Google accounts as a single pool.
- **Intelligent Load Balancing**: Distributes operations based on project health, operation type (pools), and daily usage quotas.
- **Strict Rate Limiting**: Enforces **5 requests per second per project** using `Bottleneck` to prevent Firebase 429 errors.
- **Production-Ready Queue (BullMQ)**: Asynchronous processing of jobs with Redis persistence and automatic retries.
- **Security First**: **AES-256 Encryption** for Firebase service account credentials.
- **Full Observability**: Built-in Prometheus metrics exporter and structured logging with Winston.
- **Resilient Infrastructure**: Automatic cooldown management, circuit breaker logic, and horizontal scaling.

---

## **🛠 Setup & Deployment**

### **Prerequisites**
- Docker & Docker Compose
- Node.js 18+ (for local development)

### **Docker Deployment (Recommended)**
1.  **Clone & Config**: 
    ```bash
    cp .env.example .env
    # Update your ENCRYPTION_KEY and API_KEY in .env
    ```
2.  **Start Platform**:
    ```bash
    docker-compose up -d --build
    ```
3.  **Scale Workers**:
    ```bash
    docker-compose up -d --scale worker=8
    ```

### **Local Development**
1.  **Start Redis & PostgreSQL** (e.g., via Docker).
2.  **Install Deps**: `npm install`.
3.  **Start API Server**: `npm run dev`.
4.  **Start Worker**: `npm run worker`.

---

## **📖 Technical Overview**

### **Architecture**
- **Control API**: Express server for dashboard interactions and job queuing.
- **Worker System**: Independent BullMQ consumers for executing Firebase operations.
- **Operation Pools**: Categorize projects into `user_creation`, `password_reset`, or `email_verification`.
- **Metrics**: Exposes `/metrics` for Prometheus scraping.

### **Monitoring**
Access the real-time health and usage stats via the React dashboard or the Prometheus endpoint:
- **API**: `http://localhost:3000/api`
- **Metrics**: `http://localhost:3000/metrics`
- **Frontend**: `http://localhost:5173`

---

## **🔐 Security Best Practices**
- **Encrypted Storage**: All sensitive JSON credentials are encrypted before hitting the database.
- **API Key Auth**: The control plane requires a valid `x-api-key`.
- **Rate Limiting**: Per-project limits prevent IP-level throttling or account bans.

---

## **📜 License**
MIT License.
