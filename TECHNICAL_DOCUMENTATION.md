# Technical Documentation: Production-Grade Firebase Management Platform

## **1. System Overview**
This is a high-reliability orchestration platform for managing hundreds of Firebase projects across multiple Google accounts. It uses a distributed architecture to automate Authentication operations while strictly adhering to free-tier quotas.

### **Technology Stack**
- **Backend**: Node.js, TypeScript, Express.js.
- **Queue System**: **Redis + BullMQ** for reliable, distributed job processing with priority and batching.
- **Database**: **PostgreSQL** for persistent storage of accounts, projects, users, and detailed job history.
- **Security**: **AES-256 Encryption** for Firebase service account credentials.
- **Frontend**: React 19, React Router 7, Vite.
- **Utilities**: Winston (Professional Logging), PapaParse (CSV), Multer (Uploads), Bottleneck (Rate Limiting).

---

## **2. Architectural Patterns**
The system implements a **Level-3 Enterprise Scaling Architecture**:

1.  **Control Layer (API Server)**: Validates requests and manages orchestration.
2.  **Tenant System**: Workload partitioning with independent configurations (Execution Mode, Proxy).
3.  **Pre-Job Validation**: Real-time health checks (Admin SDK, Token, Auth Status) before batch execution.
4.  **Priority Queue System**: Multiple BullMQ queues (`high`, `normal`, `low`) for prioritized job processing.
5.  **Auth Gateway Service**: Optimized layer for batching, throttling, and execution mode enforcement (`fast` vs `safe`).
6.  **Provisioning Service**: Automated project creation via Google Cloud APIs with strict activation sequences.
7.  **Worker System**: Stateless, horizontally scalable consumers with Proxy/IP rotation support.
8.  **Global User Routing**: A persistent mapping (`users` table) ensures users are always routed to their assigned Firebase project.
9.  **Project Lifecycle Manager**: Automatically transitions projects through `active`, `cooldown`, `retiring`, `identity-blocked`, and `disabled` states.

---

## **3. Execution Modes & Optimization**

### **Execution Modes**
- **Fast Mode**: Maximum throughput, respecting per-project rate limits (5 req/sec).
- **Safe Mode**: Sequential processing with conservative delays (1s per operation) to prevent identity blocks.

### **Proxy / IP Rotation**
Workers support optional proxy configuration per tenant. If a worker IP is flagged, traffic is automatically routed through the configured proxy to maintain uptime.

### **Automatic Project Creation**
The `ProvisioningService` follows a strict sequence to ensure reliable setup:
1. Create Google Cloud Project.
2. Enable **Service Usage API** (Required for programmatic enablement).
3. Enable **Firebase Management API**.
4. Enable **Identity Toolkit API** (Firebase Auth).
5. Create Service Account and generate keys.
6. **Permission Validation**: Executes a test user creation/deletion to verify `Firebase Admin` permissions.
7. Encrypt and store credentials.

### **Manual Integration**
Manual project registration requires:
- `project_id`
- `service_account_json`
- `operation_pool`
- `web_api_key` (Optional - only needed for client-side SDKs).

---

## **4. Global User Routing & Lifecycle**

### **Consistent Routing**
The `AuthRouter` ensures that every user is mapped to a specific project:
- **Existing Users**: Looked up in the `users` table to ensure operations (like password resets) use the correct project.
- **New Users**: Assigned to the project with the lowest `user_count` in the `active` pool.
- **Mapping**: All assignments are stored in the global `users` routing table.

### **Project Lifecycle States**
- **active**: Receiving new users and processing operations.
- **retiring**: Projects > 90 days old. No new users assigned, but existing users are still serviced.
- **cooldown**: Daily quota reached or high error rate detected. Enforces a **15-minute minimum duration** to prevent state flapping.
- **disabled**: Manual or automatic (circuit breaker) disablement after 10 consecutive failures.
- **error**: Permission or configuration failures.

---

## **5. Database Schema (PostgreSQL)**

- **`google_accounts`**: Tracks account-level provisioning limits and health (`projects_created_today`, `errors_today`).
- **`projects`**: Project metadata, lifecycle state, **encrypted** credentials, and `status_changed_at` tracking.
- **`users`**: Global routing table mapping `email` to `project_id` with **transactional integrity**.
- **`project_usage`**: Daily request counters for quota management.
- **`jobs`**: Detailed record of batched operations, priority levels, and DLQ status.

---

## **6. Core Reliability Features**

### **Job Batching & Priority**
- **Batching**: Up to 100 operations are processed in a single BullMQ job to reduce Redis overhead.
- **Priority**: `password_reset` (High), `user_creation` (Normal), `bulk_import` (Low).

### **Dead Letter Queue (DLQ) Recovery**
Permanently failed jobs are stored in the DLQ. Admins can:
1. **Inspect**: View the raw JSON payload of the failed operation.
2. **Retry**: Re-queue the job into the priority system.
3. **Discard**: Mark the job as discarded to clear the backlog.

### **Strict Rate Limiting**
Every project has a dedicated **Bottleneck** limiter ensuring a maximum of **5 requests per second**, preventing 429 errors.

### **Concurrency & Scaling**
- **Stateless Workers**: Workers can be scaled horizontally across multiple servers.
- **FOR UPDATE SKIP LOCKED**: High-concurrency database operations use row-level locking to prevent race conditions during project selection and user mapping.

### **Auth Gateway Optimization**
The `AuthGatewayService` provides a centralized layer for batch processing and potential future optimizations like token caching or direct REST API calls.

---

## **7. Metrics & Monitoring**
Prometheus metrics available at `/metrics`:
- `total_jobs_processed`, `job_success_rate`, `job_failure_rate`.
- `queue_length` per priority.
- `project_health_status` (active, cooldown, retiring, disabled).
- `project_usage_distribution`.

---

## **8. Security & Logging**
- **Encryption**: AES-256-CBC with unique IVs per project. Key stored in `SERVICE_ACCOUNT_ENCRYPTION_KEY`.
- **Logging**: Structured Winston logs with automatic email masking (`john****@domain.com`).
- **Audit Trail**: Every operation is logged in `activity_logs`.
