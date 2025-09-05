-- RESET VOTES (for admin use only, run when you want to clear all votes and allow all voters to vote again)
UPDATE voters SET has_voted = 0;
TRUNCATE TABLE votes;
-- Drop and recreate database
DROP DATABASE IF EXISTS election_db;
CREATE DATABASE election_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Use the database
USE election_db;

-- Create voters table
CREATE TABLE voters (
    id INT AUTO_INCREMENT PRIMARY KEY,
    matric_number VARCHAR(20) NOT NULL UNIQUE,
    lga VARCHAR(100) NOT NULL,
    has_voted TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_matric (matric_number),
    INDEX idx_has_voted (has_voted)
);

-- Create candidates table
CREATE TABLE candidates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    nickname VARCHAR(50),
    position VARCHAR(100) NOT NULL,
    profile_picture VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_position (position)
);

-- Create votes table
CREATE TABLE votes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    voter_id INT NOT NULL,
    candidate_id INT NOT NULL,
    position VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (voter_id) REFERENCES voters(id) ON DELETE CASCADE,
    FOREIGN KEY (candidate_id) REFERENCES candidates(id) ON DELETE CASCADE,
    INDEX idx_voter (voter_id),
    INDEX idx_candidate (candidate_id),
    INDEX idx_position (position)
);

-- Insert sample voters
INSERT IGNORE INTO voters (matric_number, lga) VALUES
('ND/200950', 'Lagos Island'),
('HND/200950', 'Ikeja'),
('HND/200100A', 'Surulere'),
('ND/230300A', 'Victoria Island');

-- NOTE: Matric number format should be validated in application code to match: ND/200950, HND/200950, HND/200100A, ND/230300A


-- Insert sample candidates
INSERT IGNORE INTO candidates (name, nickname, position, profile_picture) VALUES
('AKINFENWA CHRISTOPHER TOLULOPE', 'CHOCO', 'PRO II', 'uploads/AKINFENWA CHRISTOPHER TOLULOPE.jpg'),
('farayola rofiat remilekun', 'Frayol', 'General secretary', 'uploads/farayola rofiat remilekun.jpg'),
('Soremi precious moyinoluwa', NULL, 'treasurer', 'uploads/Soremi precious moyinoluwa.jpg'),
('Adegbite Oluwadamilola Christiana', 'Stargirl', 'President', 'uploads/Adegbite Oluwadamilola Christiana.jpg'),
('Lawal Islamiyat Damilola', 'OGO', 'Assistant general secretary', 'uploads/Lawal Islamiyat Damilola.jpg'),
('Adedimeji Opeyemi Ayomide', 'Ayoola', 'Auditor', 'uploads/Adedimeji Opeyemi Ayomide.jpg'),
('Tajudeen Aramide Gavolee', 'King Gavolee', 'Social director 2', 'uploads/Tajudeen Aramide Gavolee.jpg'),
('Oyedele Fadare Oyefunbi', 'Ifa', 'President', 'uploads/Oyedele Fadare Oyefunbi.jpg'),
('Adeagbo Sheriff Olamide', 'Alfa BAM', 'Welfare Director 2', 'uploads/Adeagbo Sheriff Olamide.jpg'),
('Agoro waris olalekan', 'GOLD', 'PRO 1', 'uploads/Agoro waris olalekan.jpg'),
('Ismail Olaide Bayonle', 'OLAX', 'Vice-President', 'uploads/Ismail Olaide Bayonle.jpg');
