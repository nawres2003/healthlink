<?php
/**
 * ========================================
 * HealthLink - Slot Service (CORRIGÉ)
 * ========================================
 */

class SlotService
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /**
     * Générer les créneaux horaires d’un médecin
     */
    public function generateSlots($doctor_id, $date, $startHour = 9, $endHour = 17, $duration = 30)
    {
        $start = strtotime($date . " " . sprintf("%02d:00:00", $startHour));
        $end   = strtotime($date . " " . sprintf("%02d:00:00", $endHour));

        $created = 0;

        while ($start < $end) {

            $slotStart = date("Y-m-d H:i:00", $start);
            $slotEnd   = date("Y-m-d H:i:00", $start + ($duration * 60));

            // vérifier si le slot existe déjà
            $check = $this->conn->prepare("
                SELECT id FROM time_slots 
                WHERE doctor_id = ? AND slot_start = ?
            ");
            $check->execute([$doctor_id, $slotStart]);

            if ($check->rowCount() == 0) {
                $stmt = $this->conn->prepare("
                    INSERT INTO time_slots (doctor_id, slot_start, slot_end, is_booked, is_blocked)
                    VALUES (?, ?, ?, 0, 0)
                ");
                $stmt->execute([$doctor_id, $slotStart, $slotEnd]);
                $created++;
            }

            $start += ($duration * 60);
        }

        return $created;
    }

    /**
     * Récupérer les créneaux disponibles
     */
    public function getAvailableSlots($doctor_id, $date)
    {
        $stmt = $this->conn->prepare("
            SELECT * FROM time_slots
            WHERE doctor_id = ?
            AND DATE(slot_start) = ?
            AND is_booked = 0
            AND is_blocked = 0
            AND slot_start > NOW()
            ORDER BY slot_start ASC
        ");

        $stmt->execute([$doctor_id, $date]);
        return $stmt->fetchAll();
    }

    /**
     * Réserver un créneau (CORRIGÉ)
     */
    public function reserveSlot($doctor_id, $dateTime)
    {
        $this->conn->beginTransaction();

        try {
            // 🔥 NORMALISATION CRITIQUE (fix bug principal)
            $dateTime = date("Y-m-d H:i:00", strtotime($dateTime));

            $stmt = $this->conn->prepare("
                SELECT * FROM time_slots
                WHERE doctor_id = ?
                AND slot_start = ?
                AND is_booked = 0
                AND is_blocked = 0
                LIMIT 1
                FOR UPDATE
            ");

            $stmt->execute([$doctor_id, $dateTime]);
            $slot = $stmt->fetch();

            if (!$slot) {
                $this->conn->rollBack();
                return "NO_SLOT";
            }

            $update = $this->conn->prepare("
                UPDATE time_slots 
                SET is_booked = 1 
                WHERE id = ?
            ");
            $update->execute([$slot["id"]]);

            $this->conn->commit();
            return $slot;

        } catch (PDOException $e) {
            $this->conn->rollBack();
            error_log("[SlotService ERROR] " . $e->getMessage());
            return "NO_SLOT";
        }
    }

    /**
     * Libérer un créneau
     */
    public function releaseSlot($doctor_id, $dateTime)
    {
        $dateTime = date("Y-m-d H:i:00", strtotime($dateTime));

        $stmt = $this->conn->prepare("
            UPDATE time_slots 
            SET is_booked = 0
            WHERE doctor_id = ?
            AND slot_start = ?
        ");

        return $stmt->execute([$doctor_id, $dateTime]);
    }

    /**
     * Bloquer un créneau
     */
    public function blockSlot($slotId, $reason = null)
    {
        $stmt = $this->conn->prepare("
            UPDATE time_slots 
            SET is_blocked = 1, block_reason = ?
            WHERE id = ?
        ");

        return $stmt->execute([$reason, $slotId]);
    }

    /**
     * Débloquer un créneau
     */
    public function unblockSlot($slotId)
    {
        $stmt = $this->conn->prepare("
            UPDATE time_slots 
            SET is_blocked = 0, block_reason = NULL
            WHERE id = ?
        ");

        return $stmt->execute([$slotId]);
    }

    /**
     * Voir tous les slots d’un médecin
     */
    public function getDoctorSlots($doctor_id, $date)
    {
        $stmt = $this->conn->prepare("
            SELECT *,
                CASE 
                    WHEN is_booked = 1 THEN 'booked'
                    WHEN is_blocked = 1 THEN 'blocked'
                    ELSE 'available'
                END AS slot_status
            FROM time_slots
            WHERE doctor_id = ?
            AND DATE(slot_start) = ?
            ORDER BY slot_start ASC
        ");

        $stmt->execute([$doctor_id, $date]);
        return $stmt->fetchAll();
    }
}