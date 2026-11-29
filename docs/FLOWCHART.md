> [!IMPORTANT]
> **Status (2026-11):** target flows. Flow 1 matches the `FeedbackController` contract, but `public/index.php` is still a prototype and is not wired to it. Flows 2 and 3 (Owner login/dashboard) are not implemented.

## Flow 1: Receiving Anonymous Feedback (implemented contract)
```mermaid
flowchart TD
    A[Client sends JSON message] --> B[POST /api/feedbacks]
    B --> K[RateLimitKeyGenerator: hashed daily key]
    K --> C{RateLimiter: Redis attempts >= limit?}
    C -- Yes --> D[HTTP 429 Too Many Requests]
    C -- No --> E{message string, trimmed, 1-1000 chars?}
    E -- No --> F[HTTP 422 Unprocessable Entity]
    E -- Yes --> G[RateLimiter::hit]
    G --> H[Repository::create via Eloquent]
    H --> I[HTTP 201 Created with data]
```

## Flow 2: Admin Authentication and Session Control
```mermaid
flowchart TD
    A([Start: User tries to access /admin/dashboard]) --> B{Has an active session?}
    
    %% Active session path
    B -- Yes --> C[Access the Admin Dashboard]
    
    %% No session / Redirect path
    B -- No --> D[Redirect to /login\nHTTP 302: Found]
    D --> E[Load Login form\nHTTP 200: OK]
    
    %% Attempt loop
    E --> F[Enter username and password]
    F --> G{Exceeded retry limit in Redis?\n> 5 failed attempts}
    
    %% Brute-force lockout
    G -- Yes --> H[Temporarily block and show alert\nHTTP 429: Too Many Requests]
    H --> E
    
    %% Credentials validation
    G -- No --> I{Are credentials valid?}
    
    %% Incorrect credentials (Retry)
    I -- No --> J[Increment retry counter in Redis\nand prepare error message]
    J --> K[Render Login form with error\nHTTP 200 / 422]
    K --> F
    
    %% Correct credentials
    I -- Yes --> L[Clear retry counter in Redis\nand create PHP session]
    L --> M[Redirect to /admin/dashboard\nHTTP 302: Found]
    M --> C
    
    %% Logout flow
    C --> N{Choose to log out?}
    N -- No --> O[Continue browsing the Dashboard]
    N -- Yes --> P[Destroy the PHP session]
    P --> Q[Redirect to /login\nHTTP 302: Found]
    Q --> R([End])

```

## Flow 3: State Management and Automatic Auditing
```mermaid
flowchart TD
    A([Start: Admin on /admin/dashboard]) --> B[Load feedbacks from PostgreSQL\nHTTP 200: OK]
    B --> C{Which action does the Admin want to perform?}
    
    %% Path 1: Update State (UPDATE)
    C -- Change State\nRead / Archived / Deleted --> D["Submit HTML form\nHTTP POST to /admin/feedback/:id/status"]
    D --> E[PHP executes UPDATE on the feedbacks table]
    
    %% PostgreSQL Trigger
    E --> F{PostgreSQL Trigger:\ndid state_id change?}
    F -- Yes --> G["Insert automatic record into feedback_records\nwith app.current_user_id, old_state_id and new_state_id"]
    F -- No --> H[No audit record generated]
    
    %% Path 2: Physical Deletion (DELETE)
    C -- Delete Physically --> I["Submit HTML form\nHTTP POST to /admin/feedback/:id/delete"]
    I --> J[PHP executes DELETE FROM feedbacks]
    J --> K["PostgreSQL deletes feedback and applies\nON DELETE CASCADE on feedback_records"]
    
    %% PRG pattern redirect
    G --> L[Redirect to /admin/dashboard\nHTTP 302 / 303: Redirect]
    H --> L
    K --> L
    L --> M[Browser loads updated view\nHTTP 200: OK]
    M --> N([End])

```
