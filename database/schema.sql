CREATE DATABASE IF NOT EXISTS university_network
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE university_network;
SET time_zone = '+00:00';

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('student','alumni','faculty','admin') NOT NULL,
  status ENUM('pending_verification','active','rejected','suspended') NOT NULL DEFAULT 'pending_verification',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NULL,
  INDEX idx_users_role_status(role,status),
  INDEX idx_users_name(name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS student_profiles (
  user_id BIGINT UNSIGNED PRIMARY KEY,
  photo_path VARCHAR(255) NULL, cover_path VARCHAR(255) NULL,
  bio TEXT NULL, department VARCHAR(160) NULL, program VARCHAR(160) NULL,
  academic_year VARCHAR(40) NULL, semester VARCHAR(40) NULL, graduation_year SMALLINT NULL,
  visibility ENUM('signed_in_users','connections_only','limited') NOT NULL DEFAULT 'signed_in_users',
  cv_path VARCHAR(255) NULL,
  cv_visibility ENUM('private','connections','signed_in_users') NOT NULL DEFAULT 'private',
  cv_download_allowed TINYINT(1) NOT NULL DEFAULT 0,
  research_availability ENUM('available','limited','unavailable') NOT NULL DEFAULT 'unavailable',
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS alumni_profiles (
  user_id BIGINT UNSIGNED PRIMARY KEY,
  photo_path VARCHAR(255) NULL, cover_path VARCHAR(255) NULL, bio TEXT NULL,
  department VARCHAR(160) NULL, graduation_year SMALLINT NULL,
  `current_role` VARCHAR(160) NULL, company VARCHAR(160) NULL,
  industry VARCHAR(120) NULL, location VARCHAR(160) NULL,
  website_url VARCHAR(500) NULL, linkedin_url VARCHAR(500) NULL, github_url VARCHAR(500) NULL,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_alumni_department_batch(department,graduation_year),
  INDEX idx_alumni_industry(industry)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS faculty_profiles (
  user_id BIGINT UNSIGNED PRIMARY KEY,
  photo_path VARCHAR(255) NULL, cover_path VARCHAR(255) NULL, bio TEXT NULL,
  department VARCHAR(160) NULL, designation VARCHAR(160) NULL,
  qualifications TEXT NULL, office_hours VARCHAR(500) NULL, contact_preferences VARCHAR(500) NULL,
  research_availability ENUM('accepting','limited','not_accepting') NOT NULL DEFAULT 'limited',
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_faculty_department(department)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS club_profiles (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  created_by_user_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(180) NOT NULL, category VARCHAR(100) NULL, description TEXT NULL,
  mission TEXT NULL, logo_path VARCHAR(255) NULL, cover_path VARCHAR(255) NULL,
  contact_url VARCHAR(500) NULL, status ENUM('pending','active','suspended') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  FOREIGN KEY(created_by_user_id) REFERENCES users(id), INDEX idx_clubs_status_name(status,name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS club_representatives (
  club_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
  role ENUM('primary_admin','officer') NOT NULL DEFAULT 'officer',
  is_primary TINYINT(1) NOT NULL DEFAULT 0, acted_by_user_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL, PRIMARY KEY(club_id,user_id),
  FOREIGN KEY(club_id) REFERENCES club_profiles(id) ON DELETE CASCADE,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(acted_by_user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_club_rep_user(user_id,role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_verifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL,
  kind ENUM('initial','alumni_upgrade') NOT NULL DEFAULT 'initial',
  university_id VARCHAR(100) NULL, institutional_email VARCHAR(190) NULL,
  graduation_year SMALLINT NULL, proof_note VARCHAR(1000) NULL, proof_path VARCHAR(255) NULL,
  status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  reviewed_by BIGINT UNSIGNED NULL, reviewed_at DATETIME NULL, decision_note VARCHAR(1000) NULL,
  created_at DATETIME NOT NULL,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(reviewed_by) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_verification_queue(status,kind,created_at), INDEX idx_verification_user(user_id,kind,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS connections (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_low_id BIGINT UNSIGNED NOT NULL, user_high_id BIGINT UNSIGNED NOT NULL,
  requester_id BIGINT UNSIGNED NOT NULL,
  status ENUM('pending','accepted','rejected','cancelled') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  UNIQUE KEY uq_connection_pair(user_low_id,user_high_id),
  CHECK(user_low_id < user_high_id),
  FOREIGN KEY(user_low_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(user_high_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(requester_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_connection_inbox(user_high_id,status), INDEX idx_connection_outbox(requester_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS blocks (
  blocker_id BIGINT UNSIGNED NOT NULL, blocked_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL, PRIMARY KEY(blocker_id,blocked_id),
  CHECK(blocker_id <> blocked_id),
  FOREIGN KEY(blocker_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(blocked_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS posts (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT UNSIGNED NOT NULL, club_id BIGINT UNSIGNED NULL, acted_by_user_id BIGINT UNSIGNED NULL,
  content TEXT NOT NULL, image_path VARCHAR(255) NULL, post_type VARCHAR(40) NOT NULL DEFAULT 'general',
  visibility ENUM('signed_in_users','connections_only','limited') NOT NULL DEFAULT 'signed_in_users',
  status ENUM('published','hidden','archived') NOT NULL DEFAULT 'published',
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  FOREIGN KEY(user_id) REFERENCES users(id),
  FOREIGN KEY(club_id) REFERENCES club_profiles(id) ON DELETE SET NULL,
  FOREIGN KEY(acted_by_user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_posts_feed(status,created_at), INDEX idx_posts_author(user_id,status,created_at),
  FULLTEXT KEY ft_posts_content(content)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_comments (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  post_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
  content VARCHAR(2000) NOT NULL, status ENUM('visible','hidden') NOT NULL DEFAULT 'visible',
  created_at DATETIME NOT NULL,
  FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE,
  FOREIGN KEY(user_id) REFERENCES users(id), INDEX idx_comments_post(post_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_likes (
  post_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL,
  PRIMARY KEY(post_id,user_id), FOREIGN KEY(post_id) REFERENCES posts(id) ON DELETE CASCADE,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS post_reports (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, post_id BIGINT UNSIGNED NOT NULL,
  reporter_id BIGINT UNSIGNED NOT NULL, reason VARCHAR(500) NOT NULL,
  status ENUM('open','under_review','resolved_action_taken','dismissed') NOT NULL DEFAULT 'open',
  reviewer_id BIGINT UNSIGNED NULL, decision_note VARCHAR(1000) NULL,
  created_at DATETIME NOT NULL, reviewed_at DATETIME NULL,
  FOREIGN KEY(post_id) REFERENCES posts(id), FOREIGN KEY(reporter_id) REFERENCES users(id),
  FOREIGN KEY(reviewer_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_reports_queue(status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS jobs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, poster_user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL, organization VARCHAR(180) NOT NULL, logo_path VARCHAR(255) NULL,
  category VARCHAR(60) NOT NULL, location VARCHAR(160) NULL,
  work_mode ENUM('onsite','hybrid','remote') NOT NULL DEFAULT 'onsite',
  description TEXT NOT NULL, required_skills TEXT NULL, eligibility TEXT NULL,
  salary_min DECIMAL(12,2) NULL, salary_max DECIMAL(12,2) NULL,
  application_method ENUM('internal','external') NOT NULL DEFAULT 'internal',
  external_url VARCHAR(1000) NULL, application_instructions TEXT NULL,
  deadline DATE NULL, status ENUM('open','closed','expired','paused') NOT NULL DEFAULT 'open',
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  FOREIGN KEY(poster_user_id) REFERENCES users(id),
  INDEX idx_jobs_discovery(status,category,work_mode,deadline,created_at),
  FULLTEXT KEY ft_jobs_search(title,description,organization,required_skills)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS job_applications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
  job_id BIGINT UNSIGNED NOT NULL, message VARCHAR(1500) NULL, attachment_path VARCHAR(255) NULL,
  status ENUM('pending','reviewed','shortlisted','accepted','rejected','withdrawn') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  UNIQUE KEY uq_job_application(user_id,job_id),
  FOREIGN KEY(user_id) REFERENCES users(id), FOREIGN KEY(job_id) REFERENCES jobs(id),
  INDEX idx_job_application_owner(job_id,status,created_at), INDEX idx_job_application_user(user_id,status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saved_jobs (
  user_id BIGINT UNSIGNED NOT NULL, job_id BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL,
  PRIMARY KEY(user_id,job_id), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(job_id) REFERENCES jobs(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS research_opportunities (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, owner_user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL, area VARCHAR(100) NULL, organization VARCHAR(180) NULL,
  description TEXT NOT NULL, objectives TEXT NULL, required_skills TEXT NULL, eligibility TEXT NULL,
  openings SMALLINT UNSIGNED NULL, duration VARCHAR(120) NULL, application_instructions TEXT NULL,
  deadline DATE NULL,
  status ENUM('open','closed','filled','paused') NOT NULL DEFAULT 'open',
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  FOREIGN KEY(owner_user_id) REFERENCES users(id),
  INDEX idx_research_discovery(status,area,deadline,created_at),
  FULLTEXT KEY ft_research_search(title,area,description,required_skills)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS research_applications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
  opportunity_id BIGINT UNSIGNED NOT NULL, message TEXT NULL, attachment_path VARCHAR(255) NULL,
  status ENUM('pending','reviewed','accepted','rejected','withdrawn') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  UNIQUE KEY uq_research_application(user_id,opportunity_id),
  FOREIGN KEY(user_id) REFERENCES users(id), FOREIGN KEY(opportunity_id) REFERENCES research_opportunities(id),
  INDEX idx_research_application_owner(opportunity_id,status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS saved_research (
  user_id BIGINT UNSIGNED NOT NULL, opportunity_id BIGINT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL, PRIMARY KEY(user_id,opportunity_id),
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY(opportunity_id) REFERENCES research_opportunities(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS projects (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, owner_user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL, category VARCHAR(100) NULL, description TEXT NOT NULL,
  skills_needed TEXT NULL, team_size SMALLINT UNSIGNED NOT NULL DEFAULT 5,
  filled_positions SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  mentor_user_id BIGINT UNSIGNED NULL, deadline DATE NULL,
  application_method ENUM('internal','contact') NOT NULL DEFAULT 'internal', contact_info VARCHAR(500) NULL,
  status ENUM('open','filled','closed','paused') NOT NULL DEFAULT 'open',
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  FOREIGN KEY(owner_user_id) REFERENCES users(id), FOREIGN KEY(mentor_user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_projects_discovery(status,category,deadline,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS project_applications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, project_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL, message TEXT NULL,
  status ENUM('pending','accepted','rejected','withdrawn') NOT NULL DEFAULT 'pending',
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  UNIQUE KEY uq_project_application(project_id,user_id),
  FOREIGN KEY(project_id) REFERENCES projects(id), FOREIGN KEY(user_id) REFERENCES users(id),
  INDEX idx_project_application_owner(project_id,status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS project_members (
  project_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
  role VARCHAR(30) NOT NULL DEFAULT 'member', joined_at DATETIME NOT NULL,
  PRIMARY KEY(project_id,user_id), FOREIGN KEY(project_id) REFERENCES projects(id),
  FOREIGN KEY(user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS project_mentor_invites (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, project_id BIGINT UNSIGNED NOT NULL,
  invited_by_user_id BIGINT UNSIGNED NOT NULL, mentor_user_id BIGINT UNSIGNED NOT NULL,
  status ENUM('pending','accepted','declined','cancelled') NOT NULL DEFAULT 'pending',
  message VARCHAR(1000) NULL, created_at DATETIME NOT NULL, responded_at DATETIME NULL,
  UNIQUE KEY uq_project_mentor_invite(project_id,mentor_user_id),
  FOREIGN KEY(project_id) REFERENCES projects(id) ON DELETE CASCADE,
  FOREIGN KEY(invited_by_user_id) REFERENCES users(id), FOREIGN KEY(mentor_user_id) REFERENCES users(id),
  INDEX idx_mentor_invites_inbox(mentor_user_id,status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conversations (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  type ENUM('direct','club_inquiry') NOT NULL, club_id BIGINT UNSIGNED NULL,
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  FOREIGN KEY(club_id) REFERENCES club_profiles(id) ON DELETE CASCADE,
  INDEX idx_conversation_club(club_id,type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS conversation_participants (
  conversation_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
  last_read_at DATETIME NULL, joined_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY(conversation_id,user_id),
  FOREIGN KEY(conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_participant_inbox(user_id,last_read_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  conversation_id BIGINT UNSIGNED NOT NULL, sender_user_id BIGINT UNSIGNED NOT NULL,
  body VARCHAR(2000) NOT NULL, created_at DATETIME NOT NULL,
  FOREIGN KEY(conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  FOREIGN KEY(sender_user_id) REFERENCES users(id), INDEX idx_messages_history(conversation_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS notifications (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
  kind VARCHAR(60) NOT NULL, body VARCHAR(500) NOT NULL,
  target_type VARCHAR(50) NULL, target_id BIGINT UNSIGNED NULL,
  status ENUM('unread','read') NOT NULL DEFAULT 'unread', created_at DATETIME NOT NULL,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_notification_inbox(user_id,status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, club_id BIGINT UNSIGNED NULL,
  created_by_user_id BIGINT UNSIGNED NOT NULL, title VARCHAR(180) NOT NULL,
  category VARCHAR(100) NULL, description TEXT NOT NULL, banner_path VARCHAR(255) NULL,
  event_at DATETIME NULL, venue VARCHAR(180) NULL, online_url VARCHAR(1000) NULL,
  capacity INT UNSIGNED NULL, registration_deadline DATETIME NULL,
  registration_method ENUM('internal','external','none') NOT NULL DEFAULT 'internal',
  external_registration_url VARCHAR(1000) NULL,
  status ENUM('upcoming','ongoing','completed','cancelled') NOT NULL DEFAULT 'upcoming',
  visibility ENUM('signed_in_users','connections_only','public') NOT NULL DEFAULT 'signed_in_users',
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  FOREIGN KEY(club_id) REFERENCES club_profiles(id) ON DELETE SET NULL,
  FOREIGN KEY(created_by_user_id) REFERENCES users(id),
  INDEX idx_events_discovery(status,event_at,category)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_registrations (
  event_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
  status ENUM('registered','waitlisted','cancelled','attended') NOT NULL DEFAULT 'registered',
  created_at DATETIME NOT NULL, updated_at DATETIME NULL,
  PRIMARY KEY(event_id,user_id), FOREIGN KEY(event_id) REFERENCES events(id),
  FOREIGN KEY(user_id) REFERENCES users(id), INDEX idx_event_roster(event_id,status,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS club_members (
  club_id BIGINT UNSIGNED NOT NULL, user_id BIGINT UNSIGNED NOT NULL,
  joined_at DATETIME NOT NULL, PRIMARY KEY(club_id,user_id),
  FOREIGN KEY(club_id) REFERENCES club_profiles(id) ON DELETE CASCADE,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_club_members_user(user_id,joined_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS university_notices (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, author_user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(180) NOT NULL, content TEXT NOT NULL, category VARCHAR(80) NULL,
  attachment_path VARCHAR(255) NULL, audience ENUM('all','students','alumni','faculty') NOT NULL DEFAULT 'all',
  pinned TINYINT(1) NOT NULL DEFAULT 0, urgent TINYINT(1) NOT NULL DEFAULT 0,
  published_at DATETIME NULL, expires_at DATETIME NULL, created_at DATETIME NOT NULL,
  FOREIGN KEY(author_user_id) REFERENCES users(id),
  INDEX idx_notice_publication(published_at,expires_at,pinned)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_skills (
  user_id BIGINT UNSIGNED NOT NULL, skill VARCHAR(100) NOT NULL,
  PRIMARY KEY(user_id,skill), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_skills_name(skill)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS user_interests (
  user_id BIGINT UNSIGNED NOT NULL, interest VARCHAR(120) NOT NULL,
  PRIMARY KEY(user_id,interest), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_interests_name(interest)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_projects (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(180) NULL, description TEXT NULL, url VARCHAR(500) NULL,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, INDEX idx_profile_projects_user(user_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_achievements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(180) NULL, description TEXT NULL,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, INDEX idx_profile_achievements_user(user_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_experience (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
  title VARCHAR(180) NULL, organization VARCHAR(180) NULL, description TEXT NULL,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, INDEX idx_profile_experience_user(user_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS profile_education (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
  institution VARCHAR(180) NULL, program VARCHAR(180) NULL, year VARCHAR(40) NULL,
  FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, INDEX idx_profile_education_user(user_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS cv_download_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, student_user_id BIGINT UNSIGNED NOT NULL,
  downloaded_by BIGINT UNSIGNED NOT NULL, created_at DATETIME NOT NULL,
  FOREIGN KEY(student_user_id) REFERENCES users(id), FOREIGN KEY(downloaded_by) REFERENCES users(id),
  INDEX idx_cv_access_audit(student_user_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, actor_user_id BIGINT UNSIGNED NULL,
  action VARCHAR(100) NOT NULL, entity_type VARCHAR(80) NULL, entity_id BIGINT UNSIGNED NULL,
  details JSON NULL, created_at DATETIME NOT NULL,
  FOREIGN KEY(actor_user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_audit_created(created_at), INDEX idx_audit_entity(entity_type,entity_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

