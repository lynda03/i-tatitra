# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## ⚠️ Recent Security Audit (2025-10-07)

A comprehensive security audit was performed. **Before making any changes**, please read:
- **[LIRE_MOI_IMPORTANT.md](LIRE_MOI_IMPORTANT.md)** - Critical security corrections summary
- **[RESUME_FINAL_CORRECTIONS.md](RESUME_FINAL_CORRECTIONS.md)** - Complete corrections report
- **[SECURITE_PRODUCTION.md](SECURITE_PRODUCTION.md)** - Production deployment checklist

**Key changes made**:
- 25 dangerous files removed (test-*.php, debug-*.php, quick-login-*.php)
- 6 critical security flaws fixed (authentication bypasses, fake session code)
- Authentication standardized using SessionManager
- .gitignore and .htaccess protection added

## Project Overview

I-Tatitra is a comprehensive driving school learning platform built with PHP 8.2+ using MVC architecture. It's a French-language platform for learning the highway code (code de la route) with advanced features like gamification, spaced repetition, secure exams, messaging, and PayPal integration.

## Essential Commands

### Development Commands
- **Build CSS**: `npm run build` - Compiles TailwindCSS styles from input.css to style.css with minification
- **Watch CSS**: `npm run dev` - Watches input.css and recompiles TailwindCSS on changes
- **Install Dependencies**: `npm install` - Installs TailwindCSS and related dependencies

### Testing
- **Access Test Interface**: Navigate to `/tests/` (requires admin login)
- **Test Suites**: Authentication, Courses, Quizzes, Gamification, Security, Performance, API, Payments
- **No CLI test commands** - All testing is done through the web interface

### Database
- **Import Structure**: `mysql -u root -p i_tatitra < i_tatitra.sql` (use the newer `i_tatitra.sql` file)
- **Connection**: Default XAMPP/WAMP settings (host: 127.0.0.1, user: root, no password)
- **Database Class**: Located at `config/database.php` - Singleton pattern for connections
- **Helper Function**: Use `getDBConnection()` as shorthand for `Database::getInstance()->getConnection()`

## Architecture & Key Patterns

### MVC Structure
- **Controllers**: `/controllers/` - Handle business logic (AuthController, CoursController, etc.)
- **Models**: `/models/` - Data layer with Database singleton pattern
- **Views**: `/views/` - Templates organized by feature
- **APIs**: `/api/` - RESTful endpoints organized by module

### Database Patterns
- **Singleton Database**: Use `Database::getInstance()` for connections
- **PDO with prepared statements**: All queries use parameterized statements for SQL injection protection
- **Transaction support**: Use `beginTransaction()`, `commit()`, `rollback()` methods
- **Database caching**: `DatabaseCache` class for query result caching with table-level invalidation
- **Stored Procedures**: Database includes procedures like `check_user_badges()` and `generate_revision_cards()`

### Security Implementation
- **CSRF Protection**: All forms include CSRF tokens (`Security::generateCSRFToken()`, `Security::verifyCSRFToken()`)
- **Session Management**: Secure sessions with role-based access control (`SessionManager` class)
  - Use `SessionManager::requireAuth()` to protect pages
  - Use `SessionManager::requireRole($role)` for role-specific pages
  - Session timeout and IP validation enabled
- **Password Security**: bcrypt hashing via `Security::hashPassword()` and `Security::verifyPassword()`
- **Input Validation**: Comprehensive sanitization via `Security::sanitizeInput()`
- **Rate Limiting**: `Security::rateLimit()` for brute-force protection
- **Exam Security**: Anti-cheat measures (tab detection, copy-paste blocking) via `QuizSecurity` class

### Performance Features
- **CacheManager**: File-based caching system with compression (gzip) and TTL support
  - Methods: `set()`, `get()`, `has()`, `delete()`, `clear()`
  - Auto-compression for data >1KB
  - Requires writable `/cache` directory (created automatically if needed)
- **DatabaseCache**: Query result caching with table-level invalidation
- **Global cache functions**: `cache_get()`, `cache_set()`, `cache_remember()` for convenience
- **PerformanceOptimizer**: Automatic optimization for database queries and assets
- **SystemMonitor**: Real-time performance monitoring with configurable alerts

### File Organization
```
admin/              # Admin interface pages
api/                # REST API endpoints by module
assets/             # CSS, JS, images
config/             # Database, session, email, PayPal configs
controllers/        # MVC controllers
models/             # Data models and business logic
utils/              # Utility classes (CacheManager, etc.)
views/              # Templates and layouts
instructor/         # Instructor-specific pages
tests/              # Test interface and test suites
```

### Key Features Architecture

**User Roles**: Student, Instructor, Admin with role-based permissions

**Course System**: Formations → Chapters → Lessons with prerequisites and progress tracking

**Quiz Engine**: Multiple question types, secure exam mode, automatic grading

**Gamification**: XP points, badges, levels, leaderboards using `Gamification` model

**Spaced Repetition**: SM-2 algorithm implementation for optimized learning retention

**Messaging**: Real-time private messaging between users with file attachments

**PayPal Integration**: Complete payment processing via `PayPalManager` class
- One-time payments and recurring subscriptions
- Coupon/discount code support with validation
- Webhook handling for payment notifications
- PayPal REST API v2 integration with sandbox/live mode

**Monitoring**: SystemMonitor class for real-time metrics and alerting

**Certificate Generation**: Automated PDF certificate generation with QR code verification via `CertificateGenerator` class

**Assignments System**: Full assignment lifecycle (creation, submission, grading) with file upload support

## Configuration Files

- **Database**: `config/database.php` - DB connection settings
- **PayPal**: `config/paypal.php` - PayPal API credentials
- **Constants**: `config/constants.php` - App-wide constants
- **Session**: `config/session.php` - Session configuration
- **Email**: `config/email.php` - Email server settings
- **TailwindCSS**: `tailwind.config.js` - TailwindCSS configuration with custom colors and components

## Development Guidelines

### When Adding Features
1. Follow MVC pattern - controllers handle logic, models handle data
2. Use the Database singleton: `Database::getInstance()`
3. Implement proper CSRF protection on forms
4. Add role-based permission checks
5. Consider caching for expensive operations
6. Use prepared statements for all database queries

### Code Style
- PHP 8.2+ syntax and features
- Class-based architecture with proper namespacing
- Comprehensive error logging
- French language for user-facing content
- TailwindCSS for styling

### Security Requirements
- Always validate and sanitize user input
- Use role-based access control
- Implement CSRF tokens on state-changing operations
- Log security-related events
- Never expose sensitive information in error messages

### Performance Considerations
- Use caching for expensive database queries
- Implement lazy loading for large datasets
- Optimize SQL queries with proper indexing
- Consider compression for large cached data

### Utility Classes (utils/ directory)
- **CacheManager**: File-based caching with compression and TTL
- **DatabaseCache**: Query result caching with table-level invalidation
- **SystemMonitor**: Real-time system metrics and alerting
- **QuizSecurity**: Anti-cheat measures for secure examinations
- **CertificateGenerator**: PDF certificate generation with QR codes
- **PerformanceOptimizer**: Database and asset optimization utilities
- **Security**: Common security operations and validation

### API Architecture
The `/api/` directory contains RESTful endpoints organized by module:
- **Authentication**: `api/auth/` - Login, registration, password reset
- **Courses**: `api/courses/` - Course enrollment, draft saving
- **Lessons**: `api/lessons/` - Lesson CRUD, notes saving
- **Quiz**: `api/quiz/` - Question management, submissions, exam sessions, security monitoring
- **Messages**: `api/messages/` - Conversations, sending, file uploads, typing indicators
- **Badges**: `api/badges/` - Badge checking, user badges, listing
- **Revision**: `api/revision/` - Spaced repetition card updates, session completion
- **PayPal**: `api/paypal/` - Payment capture, webhooks
- **Certificates**: `api/certificates/` - Generation, verification, revocation, analytics
- **Assignments**: `api/assignments/` - Creation, submission, grading
- **Notifications**: `api/notifications/` - Real-time notifications, read status
- **Monitoring**: `api/monitoring/` - Performance metrics, system health

## important-instruction-reminders
Do what has been asked; nothing more, nothing less.
NEVER create files unless they're absolutely necessary for achieving your goal.
ALWAYS prefer editing an existing file to creating a new one.
NEVER proactively create documentation files (*.md) or README files. Only create documentation files if explicitly requested by the User.