-- ============================================================
-- HireSwipe Database Schema
-- File: database/hireswipe_schema.sql
-- Database: hireswipe
-- Engine: MySQL 8.0+
-- ============================================================

CREATE DATABASE IF NOT EXISTS hireswipe
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE hireswipe;

SET NAMES utf8mb4;
-- Tables are created in dependency order. This script does not drop existing data.

-- ------------------------------------------------------------
-- 1. Users: shared sign-up and sign-in information
-- Signup fields: name, email, mobile, password hash
-- Role is chosen during onboarding.
-- ------------------------------------------------------------
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    email VARCHAR(254) NOT NULL,
    mobile_number VARCHAR(20) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('seeker', 'employer') DEFAULT NULL,
    account_status ENUM('pending_verification', 'active', 'suspended', 'deleted')
        NOT NULL DEFAULT 'pending_verification',
    email_verified_at DATETIME DEFAULT NULL,
    mobile_verified_at DATETIME DEFAULT NULL,
    onboarding_completed TINYINT(1) NOT NULL DEFAULT 0,
    last_login_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_users_email (email),
    UNIQUE KEY uq_users_mobile (mobile_number),
    KEY idx_users_role_status (role, account_status)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 2. OTP verification: login/signup mobile OTP and optional
-- email verification. Store OTP hashes, never plain OTPs.
-- ------------------------------------------------------------
CREATE TABLE otp_verifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED DEFAULT NULL,
    destination VARCHAR(254) NOT NULL,
    channel ENUM('sms', 'email') NOT NULL DEFAULT 'sms',
    purpose ENUM('signup', 'login', 'verify_mobile', 'verify_email', 'reset_password')
        NOT NULL,
    otp_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    verified_at DATETIME DEFAULT NULL,
    attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    consumed_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_otp_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    KEY idx_otp_destination_purpose (destination, purpose, created_at),
    KEY idx_otp_expiry (expires_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. Password reset tokens: use a random, single-use token.
-- Store only a hash of the token.
-- ------------------------------------------------------------
CREATE TABLE password_reset_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    token_hash VARCHAR(255) NOT NULL,
    expires_at DATETIME NOT NULL,
    used_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_reset_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    KEY idx_reset_user_expiry (user_id, expires_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. Optional server-side sessions / device sessions.
-- If PHP native sessions alone are used, this table is optional.
-- ------------------------------------------------------------
CREATE TABLE user_sessions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    session_token_hash VARCHAR(255) NOT NULL,
    user_agent VARCHAR(500) DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    expires_at DATETIME NOT NULL,
    revoked_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_session_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    UNIQUE KEY uq_session_token_hash (session_token_hash),
    KEY idx_session_user_expiry (user_id, expires_at)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. Job seeker profile: onboarding step 1, 2 and 3.
-- picture_path and cv_path store relative file paths, not file data.
-- ------------------------------------------------------------
CREATE TABLE seeker_profiles (
    user_id BIGINT UNSIGNED PRIMARY KEY,
    age TINYINT UNSIGNED DEFAULT NULL,
    location VARCHAR(180) DEFAULT NULL,
    nationality VARCHAR(100) DEFAULT NULL,
    qualification VARCHAR(180) DEFAULT NULL,
    experience_years DECIMAL(4,1) UNSIGNED DEFAULT NULL,
    experience_details TEXT DEFAULT NULL,
    expected_salary_min DECIMAL(12,2) DEFAULT NULL,
    expected_salary_max DECIMAL(12,2) DEFAULT NULL,
    salary_currency CHAR(3) NOT NULL DEFAULT 'INR',
    employment_type SET(
        'full_time', 'part_time', 'contract', 'internship', 'temporary', 'freelance'
    ) DEFAULT NULL,
    industries JSON DEFAULT NULL,
    picture_path VARCHAR(500) DEFAULT NULL,
    cv_path VARCHAR(500) DEFAULT NULL,
    profile_summary TEXT DEFAULT NULL,
    profile_visibility ENUM('visible', 'hidden') NOT NULL DEFAULT 'visible',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_seeker_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT chk_seeker_age CHECK (age IS NULL OR age BETWEEN 16 AND 100),
    CONSTRAINT chk_seeker_experience CHECK (experience_years IS NULL OR experience_years >= 0),
    CONSTRAINT chk_seeker_salary CHECK (
        expected_salary_min IS NULL OR expected_salary_max IS NULL
        OR expected_salary_max >= expected_salary_min
    )
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6. Employer/company profile: onboarding step 1.
-- A user can represent one company profile in this initial version.
-- ------------------------------------------------------------
CREATE TABLE employer_profiles (
    user_id BIGINT UNSIGNED PRIMARY KEY,
    company_name VARCHAR(180) NOT NULL,
    location VARCHAR(180) NOT NULL,
    industry VARCHAR(120) NOT NULL,
    company_website VARCHAR(255) DEFAULT NULL,
    company_description TEXT DEFAULT NULL,
    logo_path VARCHAR(500) DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_employer_user FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 7. Jobs: created from employer onboarding or Post Job tab.
-- Onboarding's first job can be saved here as a draft or published job.
-- ------------------------------------------------------------
CREATE TABLE jobs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    employer_user_id BIGINT UNSIGNED NOT NULL,
    position_title VARCHAR(180) NOT NULL,
    location VARCHAR(180) NOT NULL,
    industry VARCHAR(120) NOT NULL,
    employment_type ENUM(
        'full_time', 'part_time', 'contract', 'internship', 'temporary', 'freelance'
    ) NOT NULL,
    salary_min DECIMAL(12,2) DEFAULT NULL,
    salary_max DECIMAL(12,2) DEFAULT NULL,
    salary_currency CHAR(3) NOT NULL DEFAULT 'INR',
    salary_period ENUM('hour', 'day', 'month', 'year', 'project') NOT NULL DEFAULT 'month',
    job_detail TEXT NOT NULL,
    required_qualification VARCHAR(180) DEFAULT NULL,
    required_experience_years DECIMAL(4,1) UNSIGNED DEFAULT NULL,
    status ENUM('draft', 'published', 'paused', 'closed', 'filled')
        NOT NULL DEFAULT 'draft',
    published_at DATETIME DEFAULT NULL,
    closing_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_job_employer FOREIGN KEY (employer_user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT chk_job_salary CHECK (
        salary_min IS NULL OR salary_max IS NULL OR salary_max >= salary_min
    ),
    KEY idx_jobs_status_location (status, location),
    KEY idx_jobs_employer_status (employer_user_id, status),
    KEY idx_jobs_industry_type (industry, employment_type),
    FULLTEXT KEY ft_jobs_search (position_title, job_detail, industry)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 8. Swipes: candidate/job-card likes and passes.
-- A seeker swipes on a job; an employer can swipe on a seeker.
-- For seeker swipes, job_id is set. For employer candidate swipes,
-- job_id may be NULL and employer_user_id is set.
-- ------------------------------------------------------------
CREATE TABLE swipes (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_user_id BIGINT UNSIGNED NOT NULL,
    target_user_id BIGINT UNSIGNED DEFAULT NULL,
    job_id BIGINT UNSIGNED DEFAULT NULL,
    direction ENUM('like', 'pass') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_swipe_actor FOREIGN KEY (actor_user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_swipe_target FOREIGN KEY (target_user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_swipe_job FOREIGN KEY (job_id) REFERENCES jobs(id)
        ON DELETE CASCADE,
    CONSTRAINT chk_swipe_target CHECK (
        (target_user_id IS NOT NULL AND job_id IS NULL)
        OR (target_user_id IS NULL AND job_id IS NOT NULL)
    ),
    UNIQUE KEY uq_swipe_actor_target_job (actor_user_id, target_user_id, job_id),
    KEY idx_swipes_target (target_user_id, direction),
    KEY idx_swipes_job (job_id, direction)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 9. Job applications: applications submitted by seekers.
-- ------------------------------------------------------------
CREATE TABLE job_applications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id BIGINT UNSIGNED NOT NULL,
    seeker_user_id BIGINT UNSIGNED NOT NULL,
    cover_letter TEXT DEFAULT NULL,
    status ENUM(
        'applied', 'reviewing', 'shortlisted', 'interview',
        'rejected', 'withdrawn', 'hired'
    ) NOT NULL DEFAULT 'applied',
    applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_application_job FOREIGN KEY (job_id) REFERENCES jobs(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_application_seeker FOREIGN KEY (seeker_user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    UNIQUE KEY uq_application_job_seeker (job_id, seeker_user_id),
    KEY idx_applications_seeker_status (seeker_user_id, status),
    KEY idx_applications_job_status (job_id, status)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 10. Invitations: employer invites a seeker to apply/interview.
-- ------------------------------------------------------------
CREATE TABLE job_invitations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    job_id BIGINT UNSIGNED NOT NULL,
    employer_user_id BIGINT UNSIGNED NOT NULL,
    seeker_user_id BIGINT UNSIGNED NOT NULL,
    message TEXT DEFAULT NULL,
    status ENUM('sent', 'accepted', 'declined', 'withdrawn', 'expired')
        NOT NULL DEFAULT 'sent',
    sent_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    responded_at DATETIME DEFAULT NULL,
    CONSTRAINT fk_invitation_job FOREIGN KEY (job_id) REFERENCES jobs(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_invitation_employer FOREIGN KEY (employer_user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_invitation_seeker FOREIGN KEY (seeker_user_id) REFERENCES users(id)
        ON DELETE CASCADE,
    UNIQUE KEY uq_invitation_job_seeker (job_id, seeker_user_id),
    KEY idx_invitations_seeker_status (seeker_user_id, status),
    KEY idx_invitations_employer_status (employer_user_id, status)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 11. Interviews: scheduled after mutual interest/shortlisting.
-- video_link may be a meeting URL generated by your app/provider.
-- ------------------------------------------------------------
CREATE TABLE interview_schedules (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    application_id BIGINT UNSIGNED NOT NULL,
    scheduled_by_user_id BIGINT UNSIGNED NOT NULL,
    scheduled_at DATETIME NOT NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30,
    meeting_type ENUM('video', 'phone', 'in_person') NOT NULL DEFAULT 'video',
    video_link VARCHAR(1000) DEFAULT NULL,
    location_or_instructions TEXT DEFAULT NULL,
    status ENUM('proposed', 'confirmed', 'completed', 'cancelled', 'no_show')
        NOT NULL DEFAULT 'proposed',
    employer_notes TEXT DEFAULT NULL,
    seeker_notes TEXT DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_interview_application FOREIGN KEY (application_id)
        REFERENCES job_applications(id) ON DELETE CASCADE,
    CONSTRAINT fk_interview_scheduler FOREIGN KEY (scheduled_by_user_id)
        REFERENCES users(id) ON DELETE RESTRICT,
    KEY idx_interviews_schedule (scheduled_at, status),
    KEY idx_interviews_application (application_id, status)
) ENGINE=InnoDB;

-- ============================================================
-- END OF SCHEMA
-- ============================================================
