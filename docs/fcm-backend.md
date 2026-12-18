# Firebase Cloud Messaging backend

## Configuration

Create a Firebase service account with permission to send Firebase Cloud Messaging messages. Configure these values in the server's `.env`; never commit the service-account key:

```ini
FCM_PROJECT_ID = your_firebase_project_id
FCM_CLIENT_EMAIL = firebase-adminsdk@example-project.iam.gserviceaccount.com
FCM_PRIVATE_KEY = "-----BEGIN PRIVATE KEY-----\n...\n-----END PRIVATE KEY-----\n"
```

Create the database tables using **one** of these options (do not run both):

```sh
php spark migrate
```

For a manual PostgreSQL setup, run [`fcm-postgres-schema.sql`](fcm-postgres-schema.sql) against the Song Request database instead.

The worker sends queued messages outside the Midtrans webhook request. Run it every minute using cron:

```sh
* * * * * /path/to/php /path/to/project/spark fcm:process-outbox --limit=50
```

The worker retries temporary failures with backoff, and deactivates tokens when FCM reports `UNREGISTERED`. It logs delivery diagnostics without logging device tokens or service-account credentials.

## Mobile API contract

Register or refresh an FCM token:

```http
POST /api/v1/fcm/token
Content-Type: application/json
Authorization: Bearer <user-api-token>  # optional for guest users

{
  "installation_id": "<stable app-install UUID>",
  "token": "<current Firebase registration token>"
}
```

Call this endpoint after login/app startup and from Firebase's token-refresh callback. Keep `installation_id` stable for that app installation so a refreshed FCM token retains its links to requests that are still awaiting payment. When logged in, send the API bearer token so the device record is associated with that user.

When creating a song request, include the current token and installation ID in the existing request:

```json
{
  "cafe_id": 1,
  "song_id": 1,
  "queue_type": "priority",
  "nominal": 10000,
  "guest_name": "Guest",
  "installation_id": "<stable app-install UUID>",
  "fcm_token": "<current Firebase registration token>"
}
```

The request creation endpoint accepts guest requests without a bearer token. Supplying the FCM values links that app installation to the newly created request. A later, signature-verified Midtrans `settlement` or accepted `capture` enqueues one idempotent push per linked active device. The outbox payload uses `event=payment_success` and includes `request_id` for Android notification routing.
