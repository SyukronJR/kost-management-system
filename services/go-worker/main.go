package main

import (
    "context"
    "database/sql"
    "fmt"
    "log"
    "os"
    "time"

    _ "github.com/go-sql-driver/mysql"
)

func envOrDefault(key, fallback string) string {
    if v := os.Getenv(key); v != "" {
        return v
    }
    return fallback
}

func main() {
    ctx, cancel := context.WithTimeout(context.Background(), 30*time.Second)
    defer cancel()

    dsn := envOrDefault("DB_DSN", "root:@tcp(127.0.0.1:3306)/kost_management?parseTime=true&loc=Asia%2FJakarta")
    targetPeriod := envOrDefault("BILLING_PERIOD", time.Now().AddDate(0, 1, 0).Format("2006-01"))
    dueDay := envOrDefault("DUE_DAY", "28")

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

    log.Printf("[go-worker] period=%s due_date=%s inserted=%d marked_overdue=%d", targetPeriod, dueDate, inserted, overdued)
}
