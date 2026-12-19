-- One-time upgrade from the earlier University Network schema created by this project.
-- Back up the database first. Do NOT run this after importing the current schema.sql.
USE university_network;
SET time_zone = '+00:00';

ALTER TABLE student_profiles
  ADD COLUMN photo_path VARCHAR(255) NULL,
  ADD COLUMN cover_path VARCHAR(255) NULL,
  ADD COLUMN semester VARCHAR(40) NULL,
  ADD COLUMN research_availability ENUM('available','limited','unavailable') NOT NULL DEFAULT 'unavailable';

ALTER TABLE alumni_profiles
  ADD COLUMN photo_path VARCHAR(255) NULL,
  ADD COLUMN cover_path VARCHAR(255) NULL,
  ADD COLUMN website_url VARCHAR(500) NULL,
  ADD COLUMN linkedin_url VARCHAR(500) NULL,
  ADD COLUMN github_url VARCHAR(500) NULL;

ALTER TABLE faculty_profiles
  ADD COLUMN photo_path VARCHAR(255) NULL,
  ADD COLUMN cover_path VARCHAR(255) NULL,
  ADD COLUMN qualifications TEXT NULL,
  ADD COLUMN office_hours VARCHAR(500) NULL,
  ADD COLUMN contact_preferences VARCHAR(500) NULL;

ALTER TABLE club_profiles
  ADD COLUMN mission TEXT NULL,
  ADD COLUMN logo_path VARCHAR(255) NULL,
  ADD COLUMN cover_path VARCHAR(255) NULL,
  ADD COLUMN contact_url VARCHAR(500) NULL,
  ADD COLUMN updated_at DATETIME NULL;

ALTER TABLE user_verifications
  ADD COLUMN graduation_year SMALLINT NULL,
  ADD COLUMN proof_path VARCHAR(255) NULL,
  ADD COLUMN reviewed_at DATETIME NULL,
  ADD COLUMN decision_note VARCHAR(1000) NULL;

ALTER TABLE connections ADD COLUMN updated_at DATETIME NULL;
ALTER TABLE posts ADD COLUMN updated_at DATETIME NULL;
ALTER TABLE post_comments ADD COLUMN status ENUM('visible','hidden') NOT NULL DEFAULT 'visible';
ALTER TABLE post_reports
  ADD COLUMN reviewer_id BIGINT UNSIGNED NULL,
  ADD COLUMN decision_note VARCHAR(1000) NULL,
  ADD COLUMN reviewed_at DATETIME NULL,
  ADD CONSTRAINT fk_post_reports_reviewer FOREIGN KEY(reviewer_id) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE jobs
  ADD COLUMN logo_path VARCHAR(255) NULL,
  ADD COLUMN required_skills TEXT NULL,
  ADD COLUMN eligibility TEXT NULL,
  ADD COLUMN salary_min DECIMAL(12,2) NULL,
  ADD COLUMN salary_max DECIMAL(12,2) NULL,
  ADD COLUMN application_method ENUM('internal','external') NOT NULL DEFAULT 'internal',
  ADD COLUMN external_url VARCHAR(1000) NULL,
  ADD COLUMN application_instructions TEXT NULL,
  ADD COLUMN updated_at DATETIME NULL;
ALTER TABLE job_applications
  ADD COLUMN attachment_path VARCHAR(255) NULL,
  ADD COLUMN updated_at DATETIME NULL;

ALTER TABLE research_opportunities
  ADD COLUMN organization VARCHAR(180) NULL,
  ADD COLUMN objectives TEXT NULL,
  ADD COLUMN required_skills TEXT NULL,
  ADD COLUMN eligibility TEXT NULL,
  ADD COLUMN openings SMALLINT UNSIGNED NULL,
  ADD COLUMN duration VARCHAR(120) NULL,
  ADD COLUMN application_instructions TEXT NULL,
  ADD COLUMN updated_at DATETIME NULL;
ALTER TABLE research_applications
  ADD COLUMN attachment_path VARCHAR(255) NULL,
  ADD COLUMN updated_at DATETIME NULL;
ALTER TABLE saved_research ADD COLUMN created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE projects
  ADD COLUMN skills_needed TEXT NULL,
  ADD COLUMN filled_positions SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  ADD COLUMN application_method ENUM('internal','contact') NOT NULL DEFAULT 'internal',
  ADD COLUMN contact_info VARCHAR(500) NULL,
  ADD COLUMN updated_at DATETIME NULL;
ALTER TABLE project_applications ADD COLUMN updated_at DATETIME NULL;

CREATE TABLE project_mentor_invites (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  project_id BIGINT UNSIGNED NOT NULL,
  invited_by_user_id BIGINT UNSIGNED NOT NULL,
  mentor_user_id BIGINT UNSIGNED NOT NULL,
  status ENUM('pending','accepted','declined','cancelled') NOT NULL DEFAULT 'pending',
  message VARCHAR(1000) NULL,
  created_at DATETIME NOT NULL,
  responded_at DATETIME NULL,
  UNIQUE KEY uq_project_mentor_invite(project_id,mentor_user_id),
  CONSTRAINT fk_mentor_invite_project FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE,
  CONSTRAINT fk_mentor_invite_inviter FOREIGN KEY(invited_by_user_id) REFERENCES users(id),
  CONSTRAINT fk_mentor_invite_mentor FOREIGN KEY(mentor_user_id) REFERENCES users(id),
  INDEX idx_mentor_invites_inbox(mentor_user_id,status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE conversations ADD COLUMN updated_at DATETIME NULL;
ALTER TABLE conversation_participants
  ADD COLUMN joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE events
  ADD COLUMN banner_path VARCHAR(255) NULL,
  ADD COLUMN online_url VARCHAR(1000) NULL,
  ADD COLUMN registration_method ENUM('internal','external','none') NOT NULL DEFAULT 'internal',
  ADD COLUMN external_registration_url VARCHAR(1000) NULL,
  ADD COLUMN visibility ENUM('signed_in_users','connections_only','public') NOT NULL DEFAULT 'signed_in_users',
  ADD COLUMN updated_at DATETIME NULL;
ALTER TABLE event_registrations ADD COLUMN updated_at DATETIME NULL;

ALTER TABLE university_notices
  ADD COLUMN attachment_path VARCHAR(255) NULL,
  ADD COLUMN audience ENUM('all','students','alumni','faculty') NOT NULL DEFAULT 'all',
  ADD COLUMN pinned TINYINT(1) NOT NULL DEFAULT 0,
  ADD COLUMN urgent TINYINT(1) NOT NULL DEFAULT 0;
ALTER TABLE audit_logs ADD COLUMN details JSON NULL;
