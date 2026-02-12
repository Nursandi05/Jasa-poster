-- Jasa Poster module database schema

-- Create jasa_poster table
CREATE TABLE IF NOT EXISTS jasa_poster (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    category VARCHAR(100),
    delivery_time INT DEFAULT 7, -- Default 7 days delivery time
    size VARCHAR(50), -- e.g., A4, A3, A2, A1, etc.
    price DECIMAL(10, 2),
    image VARCHAR(255),
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_title (title),
    INDEX idx_category (category),
    INDEX idx_size (size),
    INDEX idx_is_active (is_active)
);

-- Insert sample jasa poster for testing
INSERT INTO jasa_poster (title, description, category, delivery_time, size, price, image, is_active) VALUES
('Poster Event Musik', 'Desain poster untuk acara musik live dengan gaya modern dan warna-warna cerah', 'Event', 5, 'A2', 150000.00, 'event_musik.jpg', 1),
('Poster Promosi Produk', 'Poster promosi produk terbaru dengan tampilan profesional dan eye-catching', 'Promosi', 3, 'A3', 100000.00, 'promo_produk.jpg', 1),
('Poster Seminar Akademik', 'Desain poster untuk seminar akademik dengan layout formal dan informatif', 'Pendidikan', 7, 'A1', 200000.00, 'seminar_akademik.jpg', 1),
('Poster Workshop Bisnis', 'Poster untuk workshop pengembangan bisnis dengan desain modern dan elegan', 'Bisnis', 4, 'A2', 120000.00, 'workshop_bisnis.jpg', 1),
('Poster Festival Seni', 'Desain artistik untuk festival seni dengan elemen-elemen kreatif', 'Event', 6, 'A1', 180000.00, 'festival_seni.jpg', 1),

('Poster Lomba Kompetensi', 'Poster untuk lomba kompetensi mahasiswa dengan desain dinamis', 'Pendidikan', 5, 'A3', 90000.00, 'lomba_kompetensi.jpg', 1),
('Poster Launching Produk', 'Desain poster launching produk premium dengan kesan mewah', 'Promosi', 3, 'A2', 130000.00, 'launching_produk.jpg', 1),
('Poster Training Motivasi', 'Poster untuk training motivasi dengan desain inspiratif', 'Bisnis', 4, 'A3', 85000.00, 'training_motivasi.jpg', 1),
('Poster Pameran Lukisan', 'Desain poster untuk pameran lukisan dengan sentuhan artistik', 'Event', 7, 'A1', 160000.00, 'pameran_lukisan.jpg', 1),
('Poster Kuliah Umum', 'Poster untuk kuliah umum dengan layout informatif dan menarik', 'Pendidikan', 5, 'A2', 110000.00, 'kuliah_umum.jpg', 1),

('Poster Campaign Sosial', 'Poster kampanye sosial dengan pesan yang menyentuh hati', 'Promosi', 6, 'A3', 95000.00, 'campaign_sosial.jpg', 1),
('Poster Gathering Perusahaan', 'Desain poster untuk gathering karyawan dengan nuansa fun', 'Bisnis', 4, 'A2', 125000.00, 'gathering_perusahaan.jpg', 1),
('Poster Konser Band Indie', 'Poster konser band indie dengan gaya unik dan kreatif', 'Event', 5, 'A1', 140000.00, 'konser_indie.jpg', 1),
('Poster Pelatihan Digital', 'Poster pelatihan digital marketing dengan desain modern', 'Pendidikan', 3, 'A3', 80000.00, 'pelatihan_digital.jpg', 1),
('Poster Brand Awareness', 'Poster untuk meningkatkan brand awareness dengan desain impactful', 'Promosi', 4, 'A2', 115000.00, 'brand_awareness.jpg', 1),

('Poster Team Building', 'Desain poster team building dengan kesan kolaboratif', 'Bisnis', 5, 'A3', 100000.00, 'team_building.jpg', 1),
('Poster Festival Kuliner', 'Poster festival kuliner dengan elemen makanan yang menarik', 'Event', 6, 'A1', 170000.00, 'festival_kuliner.jpg', 1),
('Poster Workshop Fotografi', 'Desain poster workshop fotografi dengan sentuhan artistic', 'Pendidikan', 4, 'A2', 105000.00, 'workshop_foto.jpg', 1),
('Poster Produk Fashion', 'Poster produk fashion dengan tampilan stylish dan trendi', 'Promosi', 3, 'A2', 135000.00, 'produk_fashion.jpg', 1),
('Poster Acara Corporate', 'Poster acara corporate dengan desain profesional', 'Bisnis', 5, 'A1', 190000.00, 'acara_corporate.jpg', 1),

('Poster Konser Dangdut', 'Desain poster konser dangdut dengan nuansa meriah', 'Event', 4, 'A2', 120000.00, 'konser_dangdut.jpg', 1),
('Poster Pelatihan Softskill', 'Poster pelatihan softskill dengan desain edukatif', 'Pendidikan', 3, 'A3', 75000.00, 'pelatihan_softskill.jpg', 1),
('Poster Campaign Lingkungan', 'Poster kampanye lingkungan hidup yang menyentuh', 'Promosi', 6, 'A1', 145000.00, 'campaign_lingkungan.jpg', 1),
('Poster Gathering Keluarga', 'Desain poster gathering keluarga besar dengan nuansa hangat', 'Event', 5, 'A3', 90000.00, 'gathering_keluarga.jpg', 1),
('Poster Startup Pitching', 'Poster acara pitching startup dengan desain inovatif', 'Bisnis', 4, 'A2', 110000.00, 'startup_pitching.jpg', 1),

('Poster Workshop Makeup', 'Desain poster workshop makeup dengan tampilan estetik', 'Pendidikan', 3, 'A3', 85000.00, 'workshop_makeup.jpg', 1),
('Poster Produk Elektronik', 'Poster produk elektronik terbaru dengan desain futuristik', 'Promosi', 4, 'A2', 125000.00, 'produk_elektronik.jpg', 1),
('Poster Charity Event', 'Poster acara amal dengan desain penuh empati', 'Event', 7, 'A1', 165000.00, 'charity_event.jpg', 1),
('Poster Training Leadership', 'Poster training kepemimpinan dengan desain otoritatif', 'Pendidikan', 5, 'A2', 115000.00, 'training_leadership.jpg', 1),
('Poster Brand Launching', 'Desain poster brand launching dengan kesan eksklusif', 'Promosi', 3, 'A1', 200000.00, 'brand_launching.jpg', 1),

('Poster Company Anniversary', 'Poster anniversary perusahaan dengan desain prestisius', 'Bisnis', 6, 'A2', 150000.00, 'company_anniversary.jpg', 1),
('Poster Music Festival', 'Desain poster festival musik internasional dengan gaya global', 'Event', 7, 'A1', 185000.00, 'music_festival.jpg', 1),
('Poster Workshop Coding', 'Poster workshop programming dengan desain teknologi', 'Pendidikan', 4, 'A3', 95000.00, 'workshop_coding.jpg', 1),
('Poster Produk Kecantikan', 'Poster produk kecantikan dengan tampilan elegan', 'Promosi', 3, 'A2', 130000.00, 'produk_kecantikan.jpg', 1),
('Poster Business Summit', 'Poster business summit dengan desain eksekutif', 'Bisnis', 5, 'A1', 175000.00, 'business_summit.jpg', 1),

('Poster Art Exhibition', 'Desain poster pameran seni kontemporer dengan estetika tinggi', 'Event', 6, 'A1', 160000.00, 'art_exhibition.jpg', 1),
('Poster Academic Conference', 'Poster konferensi akademik internasional dengan layout formal', 'Pendidikan', 5, 'A2', 120000.00, 'academic_conference.jpg', 1),
('Poster Product Showcase', 'Poster showcase produk premium dengan desain mewah', 'Promosi', 4, 'A1', 190000.00, 'product_showcase.jpg', 1),
('Poster Entrepreneur Meetup', 'Poster meetup wirausaha dengan desain inspiratif', 'Bisnis', 4, 'A3', 85000.00, 'entrepreneur_meetup.jpg', 1),
('Poster Cultural Festival', 'Desain poster festival budaya dengan unsur tradisional', 'Event', 7, 'A1', 170000.00, 'cultural_festival.jpg', 1);

-- Create view for active jasa poster
CREATE OR REPLACE VIEW v_active_jasa_poster AS
SELECT
    id,
    title,
    description,
    category,
    delivery_time,
    size,
    price,
    image,
    is_active,
    created_at,
    updated_at
FROM jasa_poster
WHERE is_active = 1;