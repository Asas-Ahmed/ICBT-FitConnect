<?php
namespace FitConnect;

use PDO;

class Member {
    private $db;

    public function __construct(PDO $db) {
        $this->db = $db;
    }

    public function createMember($name, $member_code) {
        $stmt = $this->db->prepare("INSERT INTO members (name, member_code) VALUES (:name, :code)");
        $stmt->execute(['name' => $name, 'code' => $member_code]);
    }

    public function getByCode($code) {
        $stmt = $this->db->prepare("SELECT * FROM members WHERE member_code = :code");
        $stmt->execute(['code' => $code]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function checkIn($code) {
        $stmt = $this->db->prepare("UPDATE members SET last_check_in = datetime('now') WHERE member_code = :code");
        return $stmt->execute(['code' => $code]);
    }
}
