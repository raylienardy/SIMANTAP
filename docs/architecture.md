# Project Architecture

## 1. Current Architecture (Monolithic Container)
Currently, the application uses a combined Apache and PHP container.

### Component Diagram
```mermaid
graph TD
    User([User]) -- HTTP:8080 --> Web[simantap-web: Apache + PHP 8.2]
    Web -- Internal TCP --> DB[(simantap-db: MySQL 8.0)]
    
    subgraph "Docker Network (simantap-net)"
        Web
        DB
    end
    
    subgraph "Persistence"
        DB --- Vol[(mysql_data volume)]
    end
```

### Technical Details
- **Entrypoint**: Apache starts and handles both HTTP requests and PHP execution via `mod_php`.
- **Connectivity**: PHP connects to MySQL using the hostname `db` defined in the internal bridge network.
- **Isolation**: Port 3306 is not exposed to the host; all database traffic is internal.

---

## 2. Proposed Architecture (Decoupled Services)
The planned transition involves separating the web server from the PHP execution environment.

### Component Diagram
```mermaid
graph TD
    User([User]) -- HTTP:8080 --> Nginx[simantap-nginx: Nginx]
    Nginx -- FastCGI:9000 --> PHP[simantap-php: PHP-FPM 8.2]
    PHP -- Internal TCP --> DB[(simantap-db: MySQL 8.0)]
    
    subgraph "Docker Network (simantap-net)"
        Nginx
        PHP
        DB
    end
    
    subgraph "Persistence"
        DB --- Vol[(mysql_data volume)]
        Nginx --- AppCode[(app/ folder)]
        PHP --- AppCode
    end
```

### Why Transition?
| Feature | Apache + PHP (Actual) | Nginx + PHP-FPM (Target) |
| :--- | :--- | :--- |
| **Isolation** | Combined (Server and App in one container) | Separated concerns |
| **Management** | Single service lifecycle | Independent service lifecycle & updates |
| **Operational Complexity** | Simpler | More complex (additional inter-container coordination) |

---

## 3. Infrastructure Policies
- **Resource Limits**: Configured in `docker-compose.yml` to prevent resource exhaustion.
- **Log Management**: Standardized on `json-file` driver with rotation (10MB x 3 files) to ensure disk stability.
- **Security**: Environment variables used for all secrets; `.env` never committed.
