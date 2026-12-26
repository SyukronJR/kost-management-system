package main

import (
	"bytes"
	"context"
	"crypto/hmac"
	"crypto/sha256"
	"database/sql"
	"encoding/hex"
	"encoding/json"
	"fmt"
	"log"
	"net/http"
	"os"
	"time"

	_ "github.com/go-sql-driver/mysql"
)

type notifJob struct {
	ID           int64
	InvoiceID    int64
	Channel      string
	ReminderType string
	Attempts     int
	Amount       int64
	PeriodMonth  string
	DueDate      time.Time
	TenantName   string
	TenantPhone  sql.NullString
	RoomCode     string
}

func envOrDefault(key, fallback string) string {
	if v := os.Getenv(key); v != "" {
		return v
	}
	return fallback
}

func main() {
	ctx, cancel := context.WithTimeout(context.Background(), 45*time.Second)
	defer cancel()

	dsn := envOrDefault("DB_DSN", "root:@tcp(127.0.0.1:3306)/kost_management?parseTime=true&loc=Asia%2FJakarta")
	targetPeriod := envOrDefault("BILLING_PERIOD", time.Now().AddDate(0, 1, 0).Format("2006-01"))
	dueDay := envOrDefault("DUE_DAY", "28")
	webhookURL := os.Getenv("NOTIFY_WEBHOOK_URL")

	db, err := sql.Open("mysql", dsn)
	if err != nil {
		log.Fatalf("gagal membuka koneksi mysql: %v", err)
	}
	defer db.Close()

	if err := db.PingContext(ctx); err != nil {
		log.Fatalf("gagal ping mysql: %v", err)
	}

	dueDate := fmt.Sprintf("%s-%s", targetPeriod, dueDay)

	insertQuery := `
		INSERT IGNORE INTO invoices (tenancy_id, period_month, due_date, amount, status, created_at, updated_at)
		SELECT
			t.id,
			?,
			?,
			t.agreed_price,
			'unpaid',
			NOW(),
			NOW()
		FROM tenancies t
		WHERE t.status = 'active'
	`
	res, err := db.ExecContext(ctx, insertQuery, targetPeriod, dueDate)
	if err != nil {
		log.Fatalf("gagal generate invoice periode %s: %v", targetPeriod, err)
	}
	inserted, _ := res.RowsAffected()

	overdueRes, err := db.ExecContext(ctx, `
		UPDATE invoices
		SET status = 'overdue', updated_at = NOW()
		WHERE status = 'unpaid' AND due_date < CURDATE()
	`)
	if err != nil {
		log.Fatalf("gagal update status overdue: %v", err)
	}
	overdued, _ := overdueRes.RowsAffected()

	enqueueQuery := `
		INSERT IGNORE INTO notification_logs (invoice_id, channel, reminder_type, status, attempts, next_retry_at, created_at, updated_at)
		SELECT
			i.id,
			'webhook',
			CASE
				WHEN i.due_date < CURDATE() THEN 'OVERDUE'
				WHEN i.due_date = CURDATE() THEN 'H-0'
				ELSE 'H-3'
			END,
			'pending',
			0,
			NOW(),
			NOW(),
			NOW()
		FROM invoices i
		WHERE i.status IN ('unpaid', 'overdue')
		  AND i.due_date <= DATE_ADD(CURDATE(), INTERVAL 3 DAY)
	`
	enqRes, err := db.ExecContext(ctx, enqueueQuery)
	if err != nil {
		log.Fatalf("gagal enqueue notification_logs: %v", err)
	}
	enqueued, _ := enqRes.RowsAffected()

	rows, err := db.QueryContext(ctx, `
		SELECT
			n.id, n.invoice_id, n.channel, n.reminder_type, n.attempts,
			i.amount, i.period_month, i.due_date,
			u.name, u.phone, r.code
		FROM notification_logs n
		JOIN invoices i ON i.id = n.invoice_id
		JOIN tenancies t ON t.id = i.tenancy_id
		JOIN users u ON u.id = t.tenant_user_id
		JOIN rooms r ON r.id = t.room_id
		WHERE n.status IN ('pending', 'failed')
		  AND n.attempts < 3
		  AND (n.next_retry_at IS NULL OR n.next_retry_at <= NOW())
		ORDER BY n.id ASC
		LIMIT 50
	`)
	if err != nil {
		log.Fatalf("gagal query antrean notifikasi: %v", err)
	}
	defer rows.Close()

	var jobs []notifJob
	for rows.Next() {
		var j notifJob
		if err := rows.Scan(
			&j.ID, &j.InvoiceID, &j.Channel, &j.ReminderType, &j.Attempts,
			&j.Amount, &j.PeriodMonth, &j.DueDate,
			&j.TenantName, &j.TenantPhone, &j.RoomCode,
		); err != nil {
			log.Fatalf("gagal scan notif job: %v", err)
		}
		jobs = append(jobs, j)
	}

	httpClient := &http.Client{Timeout: 8 * time.Second}
	sentCount, failedCount := 0, 0

	for _, j := range jobs {
		nextAttempt := j.Attempts + 1
		errSend := sendNotification(ctx, httpClient, webhookURL, j)
		if errSend == nil {
			_, _ = db.ExecContext(ctx, `
				UPDATE notification_logs
				SET status = 'sent', attempts = ?, sent_at = NOW(), last_error = NULL, updated_at = NOW()
				WHERE id = ?
			`, nextAttempt, j.ID)
			sentCount++
			continue
		}

		backoffMinutes := 1 << nextAttempt
		nextRetry := time.Now().Add(time.Duration(backoffMinutes) * time.Minute)
		_, _ = db.ExecContext(ctx, `
			UPDATE notification_logs
			SET status = 'failed', attempts = ?, next_retry_at = ?, last_error = ?, updated_at = NOW()
			WHERE id = ?
		`, nextAttempt, nextRetry, truncateErr(errSend.Error()), j.ID)
		failedCount++
	}

	log.Printf(
		"[go-worker] period=%s due_date=%s inserted=%d marked_overdue=%d enqueued=%d sent=%d failed=%d",
		targetPeriod, dueDate, inserted, overdued, enqueued, sentCount, failedCount,
	)
}

func sendNotification(ctx context.Context, client *http.Client, webhookURL string, j notifJob) error {
	payload := map[string]any{
		"invoice_id":    j.InvoiceID,
		"reminder_type": j.ReminderType,
		"period_month":  j.PeriodMonth,
		"due_date":      j.DueDate.Format("2006-01-02"),
		"amount":        j.Amount,
		"room_code":     j.RoomCode,
		"tenant_name":   j.TenantName,
		"tenant_phone":  j.TenantPhone.String,
	}

	if webhookURL == "" {
		log.Printf("[notif-dry-run] type=%s invoice=%d room=%s tenant=%s amount=%d", j.ReminderType, j.InvoiceID, j.RoomCode, j.TenantName, j.Amount)
		return nil
	}

	body, err := json.Marshal(payload)
	if err != nil {
		return err
	}

	req, err := http.NewRequestWithContext(ctx, http.MethodPost, webhookURL, bytes.NewReader(body))
	if err != nil {
		return err
	}
	req.Header.Set("Content-Type", "application/json")

	secret := os.Getenv("INTERNAL_WEBHOOK_SECRET")
	if secret != "" {
		ts := fmt.Sprintf("%d", time.Now().Unix())
		mac := hmac.New(sha256.New, []byte(secret))
		mac.Write([]byte(ts + "."))
		mac.Write(body)
		sig := hex.EncodeToString(mac.Sum(nil))
		req.Header.Set("X-Kost-Timestamp", ts)
		req.Header.Set("X-Kost-Signature", sig)
	}

	resp, err := client.Do(req)
	if err != nil {
		return err
	}
	defer resp.Body.Close()

	if resp.StatusCode >= 300 {
		return fmt.Errorf("webhook status %d", resp.StatusCode)
	}
	return nil
}

func truncateErr(msg string) string {
	if len(msg) > 500 {
		return msg[:500]
	}
	return msg
}