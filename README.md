1. Project Overview

A Customer Relationship Management (CRM) system designed to manage the daily operations of one Anytime Fitness branch.

Provides two portals: a staff/admin portal for branch operations and a member portal for customers.

Centralizes membership records, sales leads, coaching, customer inquiries, and reporting.

2. Main Features

Member Management: register members, search records, update membership tiers, renew, freeze/unfreeze, and archive accounts.

Sales Pipeline: track prospects through six stages, assign staff, and monitor follow-ups.

Coach Tracker: manage coaches, availability, client assignments, training sessions, and ratings.

Customer Support: manage walk-in tickets and member portal inquiries with priorities, statuses, and replies.

Marketing and Reports: manage social media campaigns, view dashboard statistics, and export CSV/PDF reports.

3. User Roles and Portals

Staff/Admin: manages the dashboard, members, leads, coaches, tickets, campaigns, announcements, and archive.

Members: view membership details, coach and training information, track personal progress, submit inquiries, rate coaches, and request renewals.

Members sign in using their unique 8-digit Key Fob Number and password.

4. Membership System

Three membership options: 6 months (₱2,500/month), 12 months (₱2,200/month), and 18 months (₱1,950/month).

Membership status includes Active, Frozen, Expiring Soon, Expired, and Archived.

The system supports renewals, tier changes, and membership freezes from 1 to 6 months.

Members can request renewal through the portal; payment is handled at the front desk.

5. Technology Used

Frontend: HTML, CSS, and JavaScript.

Backend: PHP 8.1+ with MySQLi.

Database: MySQL or MariaDB, using the gym_crm_db database.

Runs locally through XAMPP using Apache and MySQL.

The browser keeps a localStorage copy of CRM data and synchronizes records with the database.

6. How the System Works

Staff or members sign in through the login page.

Users access features based on their portal and role.

The frontend handles forms and displays information; PHP APIs process requests and communicate with MySQL.

Member, lead, coach, session, ticket, campaign, and activity records are stored in the database.

Dashboard statistics and reports use the stored CRM information.

7. Security

Member passwords and Recovery PINs are hashed; database queries use prepared statements.

Password recovery uses a 6-digit Recovery PIN and a temporary reset token.

8. Conclusion

The CRM brings key gym operations into one system, reducing the need to manage members, leads, coaching, and inquiries separately.

It gives staff an overview of branch activity while allowing members to access their own membership and fitness information.