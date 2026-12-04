-- NEXORA - Event Management System
CREATE DATABASE IF NOT EXISTS nexora_event CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE nexora_event;

-- Hapus tabel lama (jika ada) supaya impor ulang selalu bersih
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS score, pengumpulan_karya, tugas_juri, kompetisi, jadwal, booth, tiket, registrasi, events, kategori, peserta;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE peserta (
  user_id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','peserta','juri') NOT NULL DEFAULT 'peserta',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE kategori (
  id_kategori INT AUTO_INCREMENT PRIMARY KEY,
  nama_kategori VARCHAR(100) NOT NULL UNIQUE,
  deskripsi TEXT
) ENGINE=InnoDB;

CREATE TABLE events (
  event_id INT AUTO_INCREMENT PRIMARY KEY,
  id_kategori INT NOT NULL,
  nama_event VARCHAR(200) NOT NULL,
  deskripsi TEXT,
  lokasi VARCHAR(200) NOT NULL,
  waktu_mulai DATETIME NOT NULL,
  waktu_selesai DATETIME NOT NULL,
  kuota INT NOT NULL DEFAULT 0,
  status ENUM('draft','published','closed') NOT NULL DEFAULT 'draft',
  FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE registrasi (
  id_registrasi INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  event_id INT NOT NULL,
  tgl_registrasi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  status ENUM('terdaftar','batal') NOT NULL DEFAULT 'terdaftar',
  UNIQUE KEY uq_user_event (user_id, event_id),
  FOREIGN KEY (user_id) REFERENCES peserta(user_id) ON DELETE CASCADE,
  FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tiket (
  id_tiket INT AUTO_INCREMENT PRIMARY KEY,
  id_registrasi INT NOT NULL UNIQUE,
  user_id INT NOT NULL,
  kode_tiket VARCHAR(30) NOT NULL UNIQUE,
  status ENUM('aktif','terpakai','batal') NOT NULL DEFAULT 'aktif',
  tanggal TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (id_registrasi) REFERENCES registrasi(id_registrasi) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES peserta(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE booth (
  id_booth INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  user_id INT NULL,
  nama_booth VARCHAR(100) NOT NULL,
  tipe_booth VARCHAR(50) NOT NULL,
  harga DECIMAL(12,2) NOT NULL DEFAULT 0,
  status ENUM('tersedia','dipesan') NOT NULL DEFAULT 'tersedia',
  FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES peserta(user_id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE jadwal (
  id_jadwal INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  nama_aktivitas VARCHAR(200) NOT NULL,
  tgl_aktivitas DATE NOT NULL,
  waktu_mulai TIME NOT NULL,
  waktu_selesai TIME NOT NULL,
  lokasi VARCHAR(200) NOT NULL,
  FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE kompetisi (
  id_kompetisi INT AUTO_INCREMENT PRIMARY KEY,
  event_id INT NOT NULL,
  nama_kompetisi VARCHAR(200) NOT NULL,
  deskripsi TEXT,
  deadline DATETIME NOT NULL,
  prize VARCHAR(100) NOT NULL DEFAULT '-',
  FOREIGN KEY (event_id) REFERENCES events(event_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tugas_juri (
  id_tugas INT AUTO_INCREMENT PRIMARY KEY,
  id_kompetisi INT NOT NULL,
  id_juri INT NOT NULL,
  UNIQUE KEY uq_kompetisi_juri (id_kompetisi, id_juri),
  FOREIGN KEY (id_kompetisi) REFERENCES kompetisi(id_kompetisi) ON DELETE CASCADE,
  FOREIGN KEY (id_juri) REFERENCES peserta(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE pengumpulan_karya (
  id_karya INT AUTO_INCREMENT PRIMARY KEY,
  id_registrasi INT NOT NULL,
  id_kompetisi INT NOT NULL,
  judul_karya VARCHAR(200) NOT NULL,
  file_karya VARCHAR(255) NOT NULL,
  waktu_submit TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_reg_kompetisi (id_registrasi, id_kompetisi),
  FOREIGN KEY (id_registrasi) REFERENCES registrasi(id_registrasi) ON DELETE CASCADE,
  FOREIGN KEY (id_kompetisi) REFERENCES kompetisi(id_kompetisi) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE score (
  id_score INT AUTO_INCREMENT PRIMARY KEY,
  id_tugas INT NOT NULL,
  id_karya INT NOT NULL,
  id_juri INT NOT NULL,
  total_nilai DECIMAL(5,2) NOT NULL,
  tgl_nilai TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_tugas_karya (id_tugas, id_karya),
  FOREIGN KEY (id_tugas) REFERENCES tugas_juri(id_tugas) ON DELETE CASCADE,
  FOREIGN KEY (id_karya) REFERENCES pengumpulan_karya(id_karya) ON DELETE CASCADE,
  FOREIGN KEY (id_juri) REFERENCES peserta(user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ================= DATA CONTOH =================
-- Semua akun demo memakai password: password
INSERT INTO peserta (nama,email,password,role) VALUES
('Administrator','admin@nexora.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin'),
('Juri Satu','juri@nexora.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','juri'),
('Peserta Contoh','peserta@nexora.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','peserta');

INSERT INTO kategori (nama_kategori,deskripsi) VALUES
('Seminar','Kegiatan seminar dan talkshow'),
('Workshop','Pelatihan praktik langsung'),
('Kompetisi','Lomba dan kompetisi'),
('Expo','Pameran dengan booth');

INSERT INTO events (id_kategori,nama_event,deskripsi,lokasi,waktu_mulai,waktu_selesai,kuota,status) VALUES
(1,'Seminar Nasional Teknologi Pendidikan','Seminar tentang tren teknologi dalam dunia pendidikan.','Aula Utama, Bandung','2026-12-10 09:00:00','2026-12-10 15:00:00',100,'published'),
(4,'NEXORA Tech Expo 2026','Pameran teknologi dua hari dengan booth, jadwal acara, dan kompetisi.','Gedung Serbaguna, Bandung','2026-12-20 08:00:00','2026-12-21 17:00:00',200,'published'),
(2,'Workshop Web Development PHP','Belajar membuat aplikasi web dengan PHP native dan MySQL.','Lab Komputer FPMIPA','2026-12-28 13:00:00','2026-12-28 16:00:00',30,'draft');

INSERT INTO jadwal (event_id,nama_aktivitas,tgl_aktivitas,waktu_mulai,waktu_selesai,lokasi) VALUES
(2,'Pembukaan & Keynote','2026-12-20','08:00','09:30','Panggung Utama'),
(2,'Pameran Booth','2026-12-20','10:00','16:00','Hall Expo'),
(2,'Final Lomba Coding','2026-12-21','09:00','15:00','Lab Komputer'),
(2,'Penutupan & Pengumuman Juara','2026-12-21','15:30','17:00','Panggung Utama');

INSERT INTO booth (event_id,nama_booth,tipe_booth,harga) VALUES
(2,'Booth A1','Kecil',500000),
(2,'Booth A2','Kecil',500000),
(2,'Booth B1','Sedang',1000000),
(2,'Booth C1','Besar',2000000);

INSERT INTO kompetisi (event_id,nama_kompetisi,deskripsi,deadline,prize) VALUES
(2,'Lomba Coding','Selesaikan studi kasus pemrograman dan kumpulkan source code dalam format ZIP.','2026-12-19 23:59:00','Rp 5.000.000 + sertifikat'),
(2,'Lomba Poster Digital','Rancang poster bertema teknologi untuk masa depan, kumpulkan dalam format PDF/PNG.','2026-12-19 23:59:00','Rp 2.500.000 + sertifikat');

INSERT INTO tugas_juri (id_kompetisi,id_juri) VALUES (1,2),(2,2);
