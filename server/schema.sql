-- قابچی (Qabchi) — schema for admin panel + mobile API
-- Engine: MariaDB 10.x / MySQL 8, utf8mb4

CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(64) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at DATETIME NOT NULL,
  last_login_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  phone VARCHAR(20) NOT NULL UNIQUE,
  name VARCHAR(120) NULL,
  plan_slug VARCHAR(32) NOT NULL DEFAULT 'free',
  plan_expires_at DATETIME NULL,
  credits INT NOT NULL DEFAULT 0,
  ai_daily_limit INT NULL,
  is_blocked TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL,
  last_seen_at DATETIME NULL,
  INDEX idx_users_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS otp_codes (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  phone VARCHAR(20) NOT NULL,
  code_hash CHAR(64) NOT NULL,
  attempts INT NOT NULL DEFAULT 0,
  ip VARCHAR(64) NULL,
  expires_at DATETIME NOT NULL,
  used_at DATETIME NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_otp_phone (phone, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sessions (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT NOT NULL,
  token_hash CHAR(64) NOT NULL UNIQUE,
  device_id VARCHAR(128) NULL,
  device_name VARCHAR(128) NULL,
  ip VARCHAR(64) NULL,
  created_at DATETIME NOT NULL,
  last_used_at DATETIME NULL,
  expires_at DATETIME NOT NULL,
  revoked_at DATETIME NULL,
  INDEX idx_sessions_user (user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS plans (
  slug VARCHAR(32) PRIMARY KEY,
  title VARCHAR(80) NOT NULL,
  price_toman INT NOT NULL DEFAULT 0,
  days INT NOT NULL DEFAULT 0,
  credits INT NOT NULL DEFAULT 0,
  daily_ai_limit INT NOT NULL DEFAULT 5,
  features_json TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  sort INT NOT NULL DEFAULT 0,
  updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS credit_ledger (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT NOT NULL,
  delta INT NOT NULL,
  reason VARCHAR(190) NULL,
  admin_id INT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_ledger_user (user_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_tools (
  slug VARCHAR(40) PRIMARY KEY,
  title_fa VARCHAR(120) NOT NULL,
  description_fa VARCHAR(255) NULL,
  kind VARCHAR(20) NOT NULL DEFAULT 'text',
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  credit_cost INT NOT NULL DEFAULT 0,
  daily_limit INT NULL,
  model VARCHAR(120) NULL,
  endpoint_path VARCHAR(190) NULL,
  prompt_prefix TEXT NULL,
  sort INT NOT NULL DEFAULT 0,
  updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ai_jobs (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT NOT NULL,
  tool VARCHAR(40) NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'queued',
  model VARCHAR(120) NULL,
  input_meta VARCHAR(255) NULL,
  prompt MEDIUMTEXT NULL,
  params_json TEXT NULL,
  input_file VARCHAR(190) NULL,
  output_file VARCHAR(190) NULL,
  result_json MEDIUMTEXT NULL,
  error TEXT NULL,
  credits_charged INT NOT NULL DEFAULT 0,
  attempts INT NOT NULL DEFAULT 0,
  latency_ms INT NULL,
  created_at DATETIME NOT NULL,
  finished_at DATETIME NULL,
  INDEX idx_jobs_user (user_id, created_at),
  INDEX idx_jobs_status (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rate_limits (
  k VARCHAR(160) PRIMARY KEY,
  hits INT NOT NULL DEFAULT 0,
  window_started_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS usage_log (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT NOT NULL,
  tool VARCHAR(40) NOT NULL,
  day CHAR(10) NOT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_usage_user_day (user_id, day)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sms_log (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  phone VARCHAR(20) NOT NULL,
  purpose VARCHAR(40) NULL,
  provider VARCHAR(20) NULL,
  status VARCHAR(20) NOT NULL,
  message VARCHAR(500) NULL,
  response TEXT NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_sms_phone (phone, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS announcements (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(190) NOT NULL,
  body TEXT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  starts_at DATETIME NULL,
  ends_at DATETIME NULL,
  created_at DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS feature_flags (
  name VARCHAR(60) PRIMARY KEY,
  enabled TINYINT(1) NOT NULL DEFAULT 0,
  description_fa VARCHAR(255) NULL,
  updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  `key` VARCHAR(80) PRIMARY KEY,
  value MEDIUMTEXT NULL,
  updated_at DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS app_events (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id BIGINT NULL,
  name VARCHAR(60) NOT NULL,
  meta VARCHAR(500) NULL,
  created_at DATETIME NOT NULL,
  INDEX idx_events_name (name, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed plans (only two plans; everything is free during testing)
INSERT IGNORE INTO plans (slug, title, price_toman, days, credits, daily_ai_limit, features_json, is_active, sort, updated_at) VALUES
('free', 'رایگان', 0, 0, 0, 5, '["ویرایش کامل عکس و ویدیو و صدا","قابلیت‌های آن‌دستگاه رایگان","سهمیهٔ روزانهٔ محدود برای ابزارهای هوش مصنوعی"]', 1, 1, NOW()),
('pro', 'پرو', 0, 30, 0, 50, '["همهٔ قابلیت‌های رایگان","سهمیهٔ روزانهٔ بیشتر برای ابزارهای هوش مصنوعی","خروجی بدون واترمارک","دسترسی زودهنگام به ابزارهای آزمایشی"]', 1, 2, NOW());

-- Seed feature flags (all off by default until admin enables them)
INSERT IGNORE INTO feature_flags (name, enabled, description_fa) VALUES
('ai', 0, 'کلید اصلی همهٔ قابلیت‌های هوش مصنوعی'),
('subtitle', 0, 'زیرنویس خودکار و ترجمهٔ گفتار (فارسی/انگلیسی)'),
('translate', 0, 'ترجمهٔ متن و زیرنویس'),
('background_remove', 0, 'حذف پس‌زمینهٔ عکس و ویدیو'),
('image_edit', 0, 'پاک‌کن جادویی، حذف شیء، بهبود و بزرگ‌نمایی عکس'),
('upscale', 0, 'بزرگ‌نمایی و افزایش کیفیت'),
('audio_ai', 0, 'حذف نویز و جداسازی آواز با هوش مصنوعی'),
('tts', 0, 'تبدیل متن به گفتار'),
('image_gen', 0, 'تولید عکس با هوش مصنوعی'),
('video_gen', 0, 'تولید ویدیو با هوش مصنوعی'),
('templates', 0, 'قالب‌های آماده'),
('cloud_sync', 0, 'همگام‌سازی ابری (آینده)');

-- Seed AI tools. disabled until admin fills API key and enables them.
INSERT IGNORE INTO ai_tools (slug, title_fa, description_fa, kind, enabled, credit_cost, daily_limit, model, endpoint_path, prompt_prefix, sort, updated_at) VALUES
('subtitle', 'زیرنویس خودکار', 'تبدیل گفتار فایل صوتی یا ویدیو به زیرنویس فارسی/انگلیسی با ترجمه', 'stt', 0, 0, 2, NULL, NULL, NULL, 1, NOW()),
('translate', 'ترجمهٔ متن', 'ترجمهٔ متن یا زیرنویس بین فارسی و انگلیسی', 'text', 0, 0, 20, NULL, NULL, NULL, 2, NOW()),
('chat', 'دستیار هوشمند', 'پرسش و پاسخ و پیشنهاد ویرایش', 'text', 0, 0, 20, NULL, NULL, NULL, 3, NOW()),
('background_remove', 'حذف پس‌زمینه', 'حذف پس‌زمینهٔ عکس و خروجی PNG شفاف', 'image_edit', 0, 0, 5, NULL, NULL, 'Remove the background completely and return only the main subject on a transparent background.', 4, NOW()),
('image_edit', 'پاک‌کن جادویی و ویرایش عکس', 'حذف شیء، تغییر پس‌زمینه و ویرایش بخشی از عکس با فرمان', 'image_edit', 0, 0, 5, NULL, NULL, NULL, 5, NOW()),
('upscale', 'بزرگ‌نمایی و بهبود کیفیت', 'بزرگ‌نمایی عکس و افزایش جزئیات', 'image_edit', 0, 0, 3, NULL, NULL, 'Upscale this image 2x and enhance details and sharpness.', 6, NOW()),
('noise_remove', 'حذف نویز صدا', 'حذف نویز پس‌زمینه و تمیز کردن فایل صوتی', 'audio_edit', 0, 0, 3, NULL, NULL, NULL, 7, NOW()),
('vocal_split', 'جداسازی آواز', 'جدا کردن صدای آواز از موسیقی', 'audio_edit', 0, 0, 3, NULL, NULL, NULL, 8, NOW()),
('tts', 'تبدیل متن به گفتار', 'ساخت صدای طبیعی فارسی یا انگلیسی از متن', 'tts', 0, 0, 5, NULL, NULL, NULL, 9, NOW()),
('image_gen', 'تولید عکس', 'ساخت عکس از توضیح متنی', 'image_gen', 0, 0, 3, NULL, NULL, NULL, 10, NOW()),
('video_gen', 'تولید ویدیو', 'ساخت ویدیوی کوتاه از توضیح متنی', 'video_gen', 0, 0, 1, NULL, NULL, NULL, 11, NOW());

-- Seed settings
INSERT IGNORE INTO settings (`key`, value, updated_at) VALUES
('app_name', 'قابچی', NOW()),
('app_min_version', '1', NOW()),
('app_latest_version', '0', NOW()),
('maintenance', '0', NOW()),
('signup_enabled', '1', NOW()),
('ai_enabled', '0', NOW()),
('ai_base_url', 'https://api.aban.ai/v1', NOW()),
('ai_api_key', '', NOW()),
('ai_chat_model', '', NOW()),
('ai_stt_model', '', NOW()),
('ai_image_model', '', NOW()),
('ai_tts_model', '', NOW()),
('ai_video_model', '', NOW()),
('ai_timeout', '120', NOW()),
('credits_enabled', '0', NOW()),
('free_daily_ai_limit', '5', NOW()),
('pro_daily_ai_limit', '50', NOW()),
('sms_mode', 'test', NOW()),
('sms_base_url', 'https://edge.ippanel.com/v1', NOW()),
('sms_api_key', '', NOW()),
('sms_sender', '', NOW()),
('sms_auth_scheme', 'raw', NOW()),
('sms_pattern_code', '', NOW()),
('sms_pattern_param', 'code', NOW()),
('sms_otp_text', 'کد ورود شما به قابچی: {code}', NOW()),
('otp_ttl_seconds', '120', NOW()),
('otp_length', '5', NOW()),
('app_download_url', '', NOW()),
('support_phone', '', NOW()),
('stt_local_binary', '', NOW()),
('stt_local_model', '', NOW()),
('announcement_poll', '1', NOW()),
('otp_test_code_visible', '1', NOW()),
('ai_translate_model', '', NOW()),
('sms_pattern_enabled', '0', NOW()),
('sms_webservice_from', '', NOW());
