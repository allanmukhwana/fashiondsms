-- ============================================================
-- Fashion DSMS — Database Schema
-- ============================================================
-- Run this SQL against your MySQL server to set up the database.
-- ============================================================

CREATE DATABASE IF NOT EXISTS fashiondsms
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE fashiondsms;

-- ── Users ───────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(120)  NOT NULL,
    email       VARCHAR(255)  NOT NULL UNIQUE,
    password    VARCHAR(255)  NOT NULL,           -- bcrypt hash
    role        ENUM('designer','reviewer','admin') NOT NULL DEFAULT 'designer',
    company     VARCHAR(200)  DEFAULT NULL,
    avatar_url  VARCHAR(500)  DEFAULT NULL,
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ── Projects (collections / seasons) ────────────────────────
CREATE TABLE IF NOT EXISTS projects (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(200)  NOT NULL,
    description TEXT          DEFAULT NULL,
    owner_id    INT           NOT NULL,
    status      ENUM('active','archived') NOT NULL DEFAULT 'active',
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (owner_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Project Members ─────────────────────────────────────────
CREATE TABLE IF NOT EXISTS project_members (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    project_id  INT NOT NULL,
    user_id     INT NOT NULL,
    role        ENUM('owner','collaborator','viewer') NOT NULL DEFAULT 'collaborator',
    joined_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
    UNIQUE KEY unique_member (project_id, user_id)
) ENGINE=InnoDB;

-- ── Samples (the core entity — a digital garment sample) ────
CREATE TABLE IF NOT EXISTS samples (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    project_id      INT           NOT NULL,
    created_by      INT           NOT NULL,
    title           VARCHAR(255)  NOT NULL,
    description     TEXT          DEFAULT NULL,
    garment_type    ENUM('top','bottom','full_body','outerwear','dress','accessory') NOT NULL DEFAULT 'full_body',
    status          ENUM('draft','in_review','revision_requested','approved','rejected') NOT NULL DEFAULT 'draft',
    current_version INT           NOT NULL DEFAULT 1,
    techpack_url    VARCHAR(500)  DEFAULT NULL,     -- uploaded tech pack image
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (project_id) REFERENCES projects(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id)    ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Sample Versions (each render iteration) ─────────────────
CREATE TABLE IF NOT EXISTS sample_versions (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    sample_id       INT           NOT NULL,
    version_number  INT           NOT NULL DEFAULT 1,
    render_url      VARCHAR(500)  DEFAULT NULL,     -- Perfect Corp result image URL
    task_id         VARCHAR(500)  DEFAULT NULL,     -- Perfect Corp task ID
    task_status     ENUM('pending','processing','success','error') NOT NULL DEFAULT 'pending',
    src_file_id     VARCHAR(500)  DEFAULT NULL,     -- Perfect Corp source file ID
    ref_file_id     VARCHAR(500)  DEFAULT NULL,     -- Perfect Corp reference file ID
    notes           TEXT          DEFAULT NULL,
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sample_id) REFERENCES samples(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Annotations (comments on a sample version) ──────────────
CREATE TABLE IF NOT EXISTS annotations (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    sample_id       INT           NOT NULL,
    version_id      INT           NOT NULL,
    user_id         INT           NOT NULL,
    content         TEXT          NOT NULL,
    pin_x           DECIMAL(5,2)  DEFAULT NULL,     -- % position on image (0-100)
    pin_y           DECIMAL(5,2)  DEFAULT NULL,     -- % position on image (0-100)
    created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sample_id)  REFERENCES samples(id)         ON DELETE CASCADE,
    FOREIGN KEY (version_id) REFERENCES sample_versions(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id)    REFERENCES users(id)           ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Reviews (approval / rejection log) ──────────────────────
CREATE TABLE IF NOT EXISTS reviews (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    sample_id   INT NOT NULL,
    version_id  INT NOT NULL,
    reviewer_id INT NOT NULL,
    decision    ENUM('approved','rejected','revision_requested') NOT NULL,
    comment     TEXT DEFAULT NULL,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (sample_id)  REFERENCES samples(id)         ON DELETE CASCADE,
    FOREIGN KEY (version_id) REFERENCES sample_versions(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewer_id) REFERENCES users(id)          ON DELETE CASCADE
) ENGINE=InnoDB;

-- ── Activity Log ────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS activity_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT           NOT NULL,
    action      VARCHAR(100)  NOT NULL,
    entity_type VARCHAR(50)   DEFAULT NULL,   -- 'sample', 'project', 'review', etc.
    entity_id   INT           DEFAULT NULL,
    details     TEXT          DEFAULT NULL,
    created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
