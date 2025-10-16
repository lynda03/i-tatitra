# Database Migrations - I-Tatitra

## How to Execute Migration

### Option 1: Using phpMyAdmin (Recommended for WAMP)
1. Open phpMyAdmin: `http://localhost/phpmyadmin`
2. Select database `i_tatitra`
3. Click on "SQL" tab
4. Copy and paste the content of `create_missing_tables_2025-10-10.sql`
5. Click "Go"

### Option 2: Using MySQL Command Line
```bash
# Find your MySQL bin directory, common paths:
# WAMP: C:\wamp64\bin\mysql\mysql8.x.xx\bin\
# XAMPP: C:\xampp\mysql\bin\

# Navigate to MySQL bin and run:
mysql -u root i_tatitra < "C:\wamp64\www\I-Tatitra\database\migrations\create_missing_tables_2025-10-10.sql"
```

### Option 3: Using MySQL Workbench
1. Open MySQL Workbench
2. Connect to your local server
3. File → Open SQL Script
4. Select `create_missing_tables_2025-10-10.sql`
5. Execute (Lightning icon or Ctrl+Shift+Enter)

## What This Migration Does

### Tables Created
1. ✅ **subscription_plans** - Plans d'abonnement (Free, Basic, Premium, Enterprise)
2. ✅ **user_subscriptions** - Abonnements des utilisateurs
3. ✅ **payments** - Historique des paiements
4. ✅ **system_alerts** - Alertes système pour monitoring
5. ✅ **monitoring_sessions** - Suivi des sessions utilisateurs
6. ✅ **performance_metrics** - Métriques de performance (partitionnée par trimestre)
7. ✅ **notifications** - Notifications utilisateurs (si n'existe pas déjà)

### Default Data Inserted
- ✅ 4 plans d'abonnement (Gratuit, Basic, Premium, Enterprise)
- ✅ Abonnement gratuit automatique pour tous les utilisateurs existants
- ✅ Indexes optimisés pour les requêtes du dashboard

### Features Enabled After Migration
- ✅ Admin dashboard affichera les vraies données (revenus, abonnements, etc.)
- ✅ Système de paiement PayPal totalement fonctionnel
- ✅ Monitoring système actif
- ✅ Alertes de sécurité opérationnelles
- ✅ Notifications en temps réel fonctionnelles
- ✅ Analytics de performance activées

## Verification

After running the migration, verify with:

```sql
-- Check tables created
SHOW TABLES LIKE '%subscription%';
SHOW TABLES LIKE '%payment%';
SHOW TABLES LIKE '%monitoring%';
SHOW TABLES LIKE '%alert%';

-- Check default plans
SELECT * FROM subscription_plans;

-- Check user subscriptions
SELECT COUNT(*) FROM user_subscriptions;

-- Check structure
DESCRIBE payments;
```

Expected output:
- 4 subscription plans
- All existing users have a free subscription
- All tables have proper foreign keys and indexes

## Rollback (if needed)

```sql
-- CAUTION: This will delete all data in these tables!
DROP TABLE IF EXISTS performance_metrics;
DROP TABLE IF EXISTS monitoring_sessions;
DROP TABLE IF EXISTS system_alerts;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS user_subscriptions;
DROP TABLE IF EXISTS subscription_plans;
DROP TABLE IF EXISTS notifications;
```

## Next Steps After Migration

1. ✅ Test admin dashboard - should show subscription data
2. ✅ Test payment flow in sandbox mode
3. ✅ Verify notifications work
4. ✅ Check monitoring is tracking sessions
5. ⚠️ Configure PayPal credentials in `config/paypal.php`
6. ⚠️ Set up email for payment notifications

## Support

If you encounter errors:
1. Check MySQL version (must be 5.7+ for JSON support)
2. Check user permissions (CREATE, ALTER, INDEX)
3. Verify database charset is utf8mb4
4. Check foreign key constraints are enabled

---

**Created**: 2025-10-10
**Database**: i_tatitra
**Tables Added**: 7
**Status**: Ready to execute ✅
