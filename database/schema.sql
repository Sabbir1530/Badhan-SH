CREATE DATABASE IF NOT EXISTS badhan_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE badhan_db;


CREATE TABLE roles (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    role_name   VARCHAR(50)  NOT NULL UNIQUE,
    description VARCHAR(255) DEFAULT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO roles (role_name, description) VALUES
('President',         'Full access to all modules'),
('General_Secretary', 'Full access to all modules'),
('Treasurer',         'Payment module + Member-level access'),
('IES',               'Transfusion module + Member-level access'),
('Member',            'Limited dashboard access');


CREATE TABLE users (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    name              VARCHAR(150) NOT NULL,
    department        VARCHAR(100) NOT NULL,
    session_year      VARCHAR(20)  NOT NULL,
    room_number       VARCHAR(20)  NOT NULL,
    blood_group       ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    contact_no        VARCHAR(20)  NOT NULL,
    email             VARCHAR(150) NOT NULL UNIQUE,
    username          VARCHAR(100) DEFAULT NULL UNIQUE,
    password_hash     VARCHAR(255) DEFAULT NULL,
    role_id           INT          NOT NULL DEFAULT 5,
    email_verified    TINYINT(1)   NOT NULL DEFAULT 0,
    credentials_set   TINYINT(1)   NOT NULL DEFAULT 0,
    is_active         TINYINT(1)   NOT NULL DEFAULT 1,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (role_id) REFERENCES roles(id) ON DELETE RESTRICT
) ENGINE=InnoDB;


CREATE TABLE otps (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT          DEFAULT NULL,
    email       VARCHAR(150) NOT NULL,
    otp_code    VARCHAR(10)  NOT NULL,
    purpose     ENUM('registration','forgot_password') NOT NULL DEFAULT 'registration',
    expires_at  DATETIME     NOT NULL,
    used        TINYINT(1)   NOT NULL DEFAULT 0,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE TABLE user_sessions (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT          NOT NULL,
    session_token VARCHAR(255) NOT NULL UNIQUE,
    ip_address    VARCHAR(45)  DEFAULT NULL,
    user_agent    TEXT         DEFAULT NULL,
    expires_at    DATETIME     NOT NULL,
    created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE TABLE transfusions (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    donor_name        VARCHAR(150) NOT NULL,
    blood_group       ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    address_dept      VARCHAR(200) NOT NULL,
    contact           VARCHAR(20)  NOT NULL,
    donation_date     DATE         NOT NULL,
    due_date          DATE         NOT NULL,
    added_by          INT          NOT NULL,
    created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;


CREATE TABLE transfusion_files (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    transfusion_id  INT          NOT NULL,
    file_name       VARCHAR(255) NOT NULL,
    file_path       VARCHAR(500) NOT NULL,
    file_size       INT          DEFAULT 0,
    uploaded_by     INT          NOT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (transfusion_id) REFERENCES transfusions(id) ON DELETE CASCADE,
    FOREIGN KEY (uploaded_by)    REFERENCES users(id)         ON DELETE RESTRICT
) ENGINE=InnoDB;


CREATE TABLE expenses (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    expense_date  DATE           NOT NULL,
    name          VARCHAR(150)   NOT NULL,
    purpose       VARCHAR(500)   NOT NULL,
    amount        DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
    status        ENUM('Pending','Verified','Paid') NOT NULL DEFAULT 'Pending',
    submitted_by  INT            NOT NULL,
    verified_by   INT            DEFAULT NULL,
    paid_by       INT            DEFAULT NULL,
    verified_at   DATETIME       DEFAULT NULL,
    paid_at       DATETIME       DEFAULT NULL,
    created_at    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (submitted_by)  REFERENCES users(id) ON DELETE RESTRICT,
    FOREIGN KEY (verified_by)   REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (paid_by)       REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;


CREATE TABLE earnings (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    earning_date DATE           NOT NULL,
    name         VARCHAR(150)   NOT NULL,
    purpose      VARCHAR(500)   NOT NULL,
    amount       DECIMAL(12,2)  NOT NULL DEFAULT 0.00,
    added_by     INT            NOT NULL,
    created_at   DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (added_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;


CREATE TABLE requisitions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    patient_name    VARCHAR(150) NOT NULL,
    age             INT          NOT NULL,
    blood_group     ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    unit            INT          NOT NULL DEFAULT 1,
    component       VARCHAR(100) NOT NULL,
    hospital        VARCHAR(200) NOT NULL,
    problem         TEXT         NOT NULL,
    time_of_need    DATETIME     NOT NULL,
    attendant_name  VARCHAR(150) NOT NULL,
    contact         VARCHAR(20)  NOT NULL,
    status          ENUM('Open','In Progress','Fulfilled','Cancelled') NOT NULL DEFAULT 'Open',
    created_by      INT          NOT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;


CREATE TABLE interested_donors (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    requisition_id  INT      NOT NULL,
    user_id         INT      NOT NULL,
    created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_interest (requisition_id, user_id),
    FOREIGN KEY (requisition_id) REFERENCES requisitions(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)        REFERENCES users(id)        ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE TABLE committee (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    position    VARCHAR(100) NOT NULL,
    name        VARCHAR(150) NOT NULL,
    department  VARCHAR(100) NOT NULL,
    room_no     VARCHAR(20)  NOT NULL,
    blood_group ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    contact     VARCHAR(20)  NOT NULL,
    sort_order  INT          NOT NULL DEFAULT 0,
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;


INSERT INTO committee (position, name, department, room_no, blood_group, contact, sort_order) VALUES
('Zonal Representative',              'TBD', 'TBD', '000', 'O+', '00000000000', 1),
('President',                         'TBD', 'TBD', '000', 'O+', '00000000000', 2),
('Vice President',                    'TBD', 'TBD', '000', 'O+', '00000000000', 3),
('Vice President',                    'TBD', 'TBD', '000', 'O+', '00000000000', 4),
('General Secretary',                 'TBD', 'TBD', '000', 'O+', '00000000000', 5),
('Assistant General Secretary',       'TBD', 'TBD', '000', 'O+', '00000000000', 6),
('Organizing Secretary',              'TBD', 'TBD', '000', 'O+', '00000000000', 7),
('Assistant Organizing Secretary',    'TBD', 'TBD', '000', 'O+', '00000000000', 8),
('Treasurer',                         'TBD', 'TBD', '000', 'O+', '00000000000', 9),
('Office Secretary',                  'TBD', 'TBD', '000', 'O+', '00000000000', 10),
('Press & Publication Secretary',     'TBD', 'TBD', '000', 'O+', '00000000000', 11),
('Information & Education Secretary', 'TBD', 'TBD', '000', 'O+', '00000000000', 12),
('Executive Member',                  'TBD', 'TBD', '000', 'O+', '00000000000', 13),
('Executive Member',                  'TBD', 'TBD', '000', 'O+', '00000000000', 14),
('Executive Member',                  'TBD', 'TBD', '000', 'O+', '00000000000', 15),
('Executive Member',                  'TBD', 'TBD', '000', 'O+', '00000000000', 16),
('Executive Member',                  'TBD', 'TBD', '000', 'O+', '00000000000', 17);



CREATE TABLE donor_data (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    title           VARCHAR(200) NOT NULL,
    data_date       DATE         NOT NULL,
    file_name       VARCHAR(255) NOT NULL,
    file_path       VARCHAR(500) NOT NULL,
    file_size       INT          DEFAULT 0,
    uploaded_by     INT          NOT NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE INDEX idx_donor_data_date ON donor_data(data_date);


CREATE TABLE notifications (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT          NOT NULL,
    title       VARCHAR(200) NOT NULL,
    message     TEXT         NOT NULL,
    is_read     TINYINT(1)   NOT NULL DEFAULT 0,
    link        VARCHAR(500) DEFAULT NULL,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;


CREATE INDEX idx_users_email        ON users(email);
CREATE INDEX idx_users_username     ON users(username);
CREATE INDEX idx_otps_email         ON otps(email, purpose, used);
CREATE INDEX idx_transfusions_due   ON transfusions(due_date);
CREATE INDEX idx_transfusions_date  ON transfusions(donation_date);
CREATE INDEX idx_expenses_date      ON expenses(expense_date);
CREATE INDEX idx_expenses_status    ON expenses(status);
CREATE INDEX idx_earnings_date      ON earnings(earning_date);
CREATE INDEX idx_requisitions_time  ON requisitions(time_of_need);
CREATE INDEX idx_requisitions_status ON requisitions(status);
CREATE INDEX idx_notifications_user ON notifications(user_id, is_read);
