<?php
final class DashboardController
{
    public function tenant(array $p): void
    {
        view('dashboard', ['title' => 'Dashboard Penyewa']);
    }
    public function admin(array $p): void
    {
        $stmt = db()->prepare(
            "SELECT (SELECT COUNT(*) FROM properties) AS gedung,
                (SELECT COUNT(*) FROM room_units WHERE status = 'available') AS tersedia,
                (SELECT COUNT(*) FROM room_units WHERE status = 'occupied') AS terisi,
                (SELECT COUNT(*) FROM payments pay
                  JOIN bookings b ON b.id = pay.booking_id
                  WHERE pay.status = 'pending' AND pay.proof_file IS NOT NULL
                    AND b.status IN ('waiting_approval', 'active')) AS menunggu"
        );
        $stmt->execute();
        $stats = $stmt->fetch();
        $year = (int) date('Y');
        $revenueStmt = db()->prepare(
            "SELECT MONTH(approved_at) AS month, SUM(amount) AS revenue
             FROM payments
             WHERE status = 'approved'
               AND approved_at >= ?
               AND approved_at < ?
             GROUP BY MONTH(approved_at)"
        );
        $revenueStmt->execute([
            sprintf('%04d-01-01 00:00:00', $year),
            sprintf('%04d-01-01 00:00:00', $year + 1),
        ]);
        $revenueByMonth = array_fill(1, 12, 0.0);
        foreach ($revenueStmt->fetchAll() as $row) {
            $revenueByMonth[(int) $row['month']] = (float) $row['revenue'];
        }

        view('admin/dashboard', [
            'extraCss' => ['/assets/css/dashboard.css'],
            'stats' => $stats,
            'previews' => $this->adminPreviews($stats),
            'revenueByMonth' => $revenueByMonth,
            'revenueYear' => $year,
        ]);
    }
    /** Cuplikan 5 data teratas untuk kartu statistik dashboard admin (muncul saat kursor diarahkan ke kartu). */
    private function adminPreviews(array $stats): array
    {
        $limit = 5;

        $properties = db()->query(
            "SELECT p.name, c.name AS city
             FROM properties p
             JOIN cities c ON c.id = p.city_id
             ORDER BY p.name
             LIMIT $limit"
        )->fetchAll();

        $available = db()->query(
            "SELECT p.name, COUNT(*) AS total
             FROM room_units ru
             JOIN room_classes rc ON rc.id = ru.room_class_id
             JOIN properties p ON p.id = rc.property_id
             WHERE ru.status = 'available'
             GROUP BY p.id, p.name
             ORDER BY total DESC, p.name
             LIMIT $limit"
        )->fetchAll();

        $occupied = db()->query(
            "SELECT ru.room_number, p.name AS property_name, u.name AS tenant_name
             FROM room_units ru
             JOIN room_classes rc ON rc.id = ru.room_class_id
             JOIN properties p ON p.id = rc.property_id
             LEFT JOIN bookings b ON b.room_unit_id = ru.id AND b.status = 'active'
             LEFT JOIN users u ON u.id = b.user_id
             WHERE ru.status = 'occupied'
             ORDER BY ru.updated_at DESC, ru.id DESC
             LIMIT $limit"
        )->fetchAll();

        $waiting = db()->query(
            "SELECT ru.room_number, p.name AS property_name, u.name AS tenant_name, pay.payment_type
             FROM payments pay
             JOIN bookings b ON b.id = pay.booking_id
             JOIN users u ON u.id = b.user_id
             JOIN room_units ru ON ru.id = b.room_unit_id
             JOIN room_classes rc ON rc.id = ru.room_class_id
             JOIN properties p ON p.id = rc.property_id
             WHERE pay.status = 'pending' AND pay.proof_file IS NOT NULL
               AND b.status IN ('waiting_approval', 'active')
             ORDER BY pay.id DESC
             LIMIT $limit"
        )->fetchAll();

        return [
            'gedung' => [
                'heading' => 'Daftar gedung',
                'items' => array_map(static fn (array $r): array => [
                    'title' => (string) $r['name'],
                    'sub' => (string) $r['city'],
                ], $properties),
                'more' => max(0, (int) $stats['gedung'] - $limit),
                'link' => ['url' => url('/admin/master/properties'), 'label' => 'Kelola gedung'],
            ],
            'tersedia' => [
                'heading' => 'Gedung dengan unit tersedia terbanyak',
                'items' => array_map(static fn (array $r): array => [
                    'title' => (string) $r['name'],
                    'sub' => $r['total'] . ' unit tersedia',
                ], $available),
                'more' => 0,
                'link' => ['url' => url('/admin/master/room-units'), 'label' => 'Lihat unit kamar'],
            ],
            'terisi' => [
                'heading' => 'Unit terisi terbaru',
                'items' => array_map(static fn (array $r): array => [
                    'title' => 'Kamar ' . $r['room_number'] . ' — ' . $r['property_name'],
                    'sub' => 'Penyewa: ' . ($r['tenant_name'] ?? '-'),
                ], $occupied),
                'more' => max(0, (int) $stats['terisi'] - $limit),
                'link' => ['url' => url('/admin/bookings'), 'label' => 'Lihat transaksi'],
            ],
            'menunggu' => [
                'heading' => 'Menunggu verifikasi',
                'items' => array_map(static fn (array $r): array => [
                    'title' => 'Kamar ' . $r['room_number'] . ' — ' . $r['property_name'],
                    'sub' => 'Penyewa: ' . $r['tenant_name'] . ' · ' . BookingService::paymentTypeLabel((string) $r['payment_type']),
                ], $waiting),
                'more' => max(0, (int) $stats['menunggu'] - $limit),
                'link' => ['url' => url('/admin/bookings'), 'label' => 'Lihat transaksi'],
            ],
        ];
    }
    public function receptionist(array $p): void
    {
        $propertyId = (int) current_user()['property_id'];
        $stmt = db()->prepare(
            "SELECT
            (SELECT name FROM properties WHERE id = ?) AS gedung,
            (SELECT COUNT(*) FROM room_units ru
              JOIN room_classes rc ON rc.id = ru.room_class_id
              WHERE rc.property_id = ? AND ru.status = 'available') AS tersedia,
            (SELECT COUNT(*) FROM room_units ru
              JOIN room_classes rc ON rc.id = ru.room_class_id
              WHERE rc.property_id = ? AND ru.status = 'occupied') AS terisi,
            (SELECT COUNT(*) FROM payments pay
              JOIN bookings b ON b.id = pay.booking_id
              JOIN room_units ru ON ru.id = b.room_unit_id
              JOIN room_classes rc ON rc.id = ru.room_class_id
              WHERE rc.property_id = ? AND pay.status = 'pending' AND pay.proof_file IS NOT NULL
                AND b.status IN ('waiting_approval', 'active')) AS menunggu,
            (SELECT COUNT(*) FROM bookings b
              JOIN room_units ru ON ru.id = b.room_unit_id
              JOIN room_classes rc ON rc.id = ru.room_class_id
              WHERE rc.property_id = ? AND b.status = 'active') AS aktif,
            (SELECT COUNT(*) FROM bookings b
              JOIN room_units ru ON ru.id = b.room_unit_id
              JOIN room_classes rc ON rc.id = ru.room_class_id
              WHERE rc.property_id = ? AND b.status = 'active' AND b.remaining_amount > 0
                AND b.remaining_due_date < ?) AS lewat_tempo"
        );
        $stmt->execute([$propertyId, $propertyId, $propertyId, $propertyId, $propertyId, $propertyId, date('Y-m-d')]);
        view('receptionist/dashboard', [
            'extraCss' => ['/assets/css/dashboard.css'],
            'stats' => $stmt->fetch(),
        ]);
    }
}
