<?php
namespace App;

use PDO;

class BookingController
{
    private Database $db;
    public function __construct(Database $db) { $this->db = $db; }

    public function create(int $eventId): void
    {
        $authUser = $_REQUEST['authUser'];
        $in  = json_decode(file_get_contents('php://input'), true);
        $name  = trim($in['name']  ?? '');
        $tickets = filter_var($in['tickets'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);

        if ($name === '' || $tickets === false) {
            $this->send(400, ['error' => 'Name required & tickets must be 1-10']);
            return;
        }

        $pdo = $this->db->pdo();
        $pdo->beginTransaction();

        $event = $pdo->prepare('SELECT total_seats, booked_seats FROM events WHERE id = ? FOR UPDATE');
        $event->execute([$eventId]);
        $ev = $event->fetch();
        if (!$ev) {
            $this->send(404, ['error' => 'Event not found']);
            $pdo->rollBack();
            return;
        }
        if ($ev['booked_seats'] + $tickets > $ev['total_seats']) {
            $this->send(400, ['error' => 'Not enough seats']);
            $pdo->rollBack();
            return;
        }

        $stmt = $pdo->prepare(
          'INSERT INTO bookings (user_id,event_id,user_name,tickets) VALUES (?,?,?,?)');
        $stmt->execute([$authUser->uid, $eventId, $name, $tickets]);

        $pdo->prepare('UPDATE events SET booked_seats = booked_seats + ? WHERE id = ?')
            ->execute([$tickets, $eventId]);

        $pdo->commit();
        $this->send(201, ['data'=>['booking_id'=>$pdo->lastInsertId(),'status'=>'Confirmed']]);
    }

    public function list(): void
    {
        $authUser = $_REQUEST['authUser'];
        $stmt = $this->db->pdo()->prepare(
          'SELECT b.id, b.event_id, e.name AS event_name, e.date, e.location,
                  b.tickets, b.status
           FROM bookings b
           JOIN events e ON e.id = b.event_id
           WHERE b.user_id = ?
           ORDER BY b.created_at DESC');
        $stmt->execute([$authUser->uid]);
        echo json_encode(['data'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }

    public function cancel(int $bookingId): void
    {
        $authUser = $_REQUEST['authUser'];
        $pdo = $this->db->pdo();
        $pdo->beginTransaction();

        $b = $pdo->prepare(
          'SELECT event_id, tickets, status FROM bookings WHERE id = ? AND user_id = ? FOR UPDATE');
        $b->execute([$bookingId, $authUser->uid]);
        $booking = $b->fetch(PDO::FETCH_ASSOC);
        if (!$booking) {
            $this->send(404, ['error' => 'Booking not found']);
            $pdo->rollBack();
            return;
        }
        if ($booking['status'] === 'Cancelled') {
            $this->send(400, ['error' => 'Already cancelled']);
            $pdo->rollBack();
            return;
        }

        $pdo->prepare('UPDATE bookings SET status = "Cancelled" WHERE id = ?')
            ->execute([$bookingId]);
        $pdo->prepare('UPDATE events SET booked_seats = booked_seats - ? WHERE id = ?')
            ->execute([$booking['tickets'], $booking['event_id']]);

        $pdo->commit();
        $this->send(200, ['data'=>['status'=>'Cancelled']]);
    }

    private function send(int $code, array $data): void
    {
        http_response_code($code);
        echo json_encode($data);
        exit;
    }
}