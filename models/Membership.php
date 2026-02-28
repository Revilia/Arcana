<?php
class Membership {
    private $conn;
    private $table_name = "membership";

    public $id;
    public $id_member;
    public $nama_lengkap;
    public $telepon;
    public $email;
    public $tanggal_pendaftaran;
    public $status_member;
    public $jenis_kelamin;
    public $alamat;

    public function __construct($db) {
        $this->conn = $db;
    }

    public function generateIdMember() {
        $query = "SELECT id_member FROM " . $this->table_name . " ORDER BY id DESC LIMIT 1";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        
        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $last_id = $row['id_member'];
            $num = intval(substr($last_id, 1)) + 1;
            return 'A' . str_pad($num, 4, '0', STR_PAD_LEFT);
        }
        return 'A0001';
    }

    public function create() {
        $query = "INSERT INTO " . $this->table_name . "
                  SET id_member=:id_member, nama_lengkap=:nama_lengkap, telepon=:telepon, 
                      email=:email, tanggal_pendaftaran=:tanggal_pendaftaran, 
                      status_member=:status_member, jenis_kelamin=:jenis_kelamin, alamat=:alamat";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':id_member', $this->id_member);
        $stmt->bindParam(':nama_lengkap', $this->nama_lengkap);
        $stmt->bindParam(':telepon', $this->telepon);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':tanggal_pendaftaran', $this->tanggal_pendaftaran);
        $stmt->bindParam(':status_member', $this->status_member);
        $stmt->bindParam(':jenis_kelamin', $this->jenis_kelamin);
        $stmt->bindParam(':alamat', $this->alamat);

        return $stmt->execute();
    }

    public function readAll() {
        $query = "SELECT * FROM " . $this->table_name . " ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();
        return $stmt;
    }

    public function readOne() {
        $query = "SELECT * FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        $stmt->execute();

        if ($stmt->rowCount() > 0) {
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $this->id_member = $row['id_member'];
            $this->nama_lengkap = $row['nama_lengkap'];
            $this->telepon = $row['telepon'];
            $this->email = $row['email'];
            $this->tanggal_pendaftaran = $row['tanggal_pendaftaran'];
            $this->status_member = $row['status_member'];
            $this->jenis_kelamin = $row['jenis_kelamin'];
            $this->alamat = $row['alamat'];
            return true;
        }
        return false;
    }

    public function update() {
        $query = "UPDATE " . $this->table_name . "
                  SET nama_lengkap=:nama_lengkap, telepon=:telepon, email=:email,
                      tanggal_pendaftaran=:tanggal_pendaftaran, status_member=:status_member,
                      jenis_kelamin=:jenis_kelamin, alamat=:alamat
                  WHERE id=:id";

        $stmt = $this->conn->prepare($query);

        $stmt->bindParam(':nama_lengkap', $this->nama_lengkap);
        $stmt->bindParam(':telepon', $this->telepon);
        $stmt->bindParam(':email', $this->email);
        $stmt->bindParam(':tanggal_pendaftaran', $this->tanggal_pendaftaran);
        $stmt->bindParam(':status_member', $this->status_member);
        $stmt->bindParam(':jenis_kelamin', $this->jenis_kelamin);
        $stmt->bindParam(':alamat', $this->alamat);
        $stmt->bindParam(':id', $this->id);

        return $stmt->execute();
    }

    public function delete() {
        $query = "DELETE FROM " . $this->table_name . " WHERE id = :id";
        $stmt = $this->conn->prepare($query);
        $stmt->bindParam(':id', $this->id);
        return $stmt->execute();
    }
}
?>
