<?php
namespace App;

class EventController
{
    private Database $db;
    public function __construct(Database $db) { $this->db = $db; }

    /* --------  GET /api/events  -------- */
    public function list(): void
    {
        $stmt = $this->db->pdo()->query(
          'SELECT id,name,date,location,description,total_seats,booked_seats,
                  (total_seats - booked_seats) AS available_seats
           FROM events ORDER BY date ASC');
        $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
        echo json_encode(['data' => $rows]);
    }

    /* --------  GET /api/events/{id}  -------- */
    public function show(int $id): void
    {
        $stmt = $this->db->pdo()->prepare(
          'SELECT id,name,date,location,description,total_seats,booked_seats,
                  (total_seats - booked_seats) AS available_seats
           FROM events WHERE id = ?');
        $stmt->execute([$id]);
        $ev = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$ev) {
            http_response_code(404);
            echo json_encode(['error' => 'Event not found']);
            return;
        }
        echo json_encode(['data' => $ev]);
    }
}