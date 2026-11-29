Prompt 1: Database Design
Role

You are a PHP and MySQL database developer experienced in designing simple, beginner-friendly database structures for small web applications.

Objective

Design the complete MySQL database structure for LoyaltyBox – Customer Loyalty Rewards System and generate a ready-to-import SQL file.

Context

This is a small individual college assignment. The application is for a factory that manufactures physical products sold in boxes. The factory wants to reward customers with loyalty points when they purchase products. Every product box contains a unique reward code, which customers enter on the website to receive reward points.

User types:

Customer
Admin (Factory Owner)

Technology:

MySQL database
phpMyAdmin for database management
XAMPP local server
Simple PHP using mysqli
No framework or advanced database architecture
Requirements
#	Table	What it must do
1	Customers	Store name, email, mobile number, password and account creation date. Support customer login.
2	Admin	Store admin login details, kept separate from customer accounts.
3	Products	Store product name, description, price and points awarded per box. Admin can manage products.
4	Product Codes	Store unique reward codes, each belonging to a product. Track unused or claimed status, which customer claimed it and when. Prevent a code from being claimed more than once.
5	Customer Points	Store each customer's current points balance. Keep it correct after claims and redemptions.
6	Points Transactions	Record points earned and points deducted, with transaction type, points, description and date. Maintain a proper history.
7	Rewards	Store reward name, description, required points and status. Admin can add, update and manage rewards.
8	Reward Redemptions	Store redemption requests: selected reward, points used, date and status (Pending, Approved, Rejected, Completed).
Database Rules
Use appropriate primary keys and foreign keys.
Use AUTO_INCREMENT IDs where suitable.
Use UNIQUE constraints for customer email and product reward codes.
Use suitable data types and add indexes where useful.
Prevent duplicate code claims at database level.
Maintain relationships between customers, products, codes, rewards and transactions.
Use InnoDB for tables with foreign keys.
Use simple, understandable table and column names.
Store passwords as hashes, never as plain text.
Constraints
Use basic MySQL syntax compatible with phpMyAdmin.
No stored procedures, triggers, views or complicated database features.
No unnecessary tables.
No MongoDB or other databases.
Keep it simple and suitable for a beginner PHP project.
Do not generate PHP or frontend code.
Do not create an enterprise-level database.
Expected Output
Explanation of each table and its purpose.
List of all tables with columns, data types, primary keys and foreign keys.
Explanation of relationships between tables.
Explanation of how duplicate code claims and incorrect points transactions are prevented.
A complete SQL script including:
CREATE DATABASE and USE statements
CREATE TABLE statements
Primary keys, foreign keys, unique constraints and indexes
Appropriate default values
A few sample INSERT statements for testing, if useful.
The full script as a separate file named loyaltybox.sql, ready to import through phpMyAdmin.
Important
The structure must support all customer and admin functionality described above.
Do not generate the entire application. Work only on database design and the SQL file.
Before finalizing, check that all foreign keys reference existing tables and that the script imports in the correct order without errors.

Prompt 2: Frontend UI
Role

You are a frontend developer focused on creating modern, premium-looking, responsive and user-friendly web interfaces using HTML, CSS, JavaScript and basic PHP.

Objective

Build the complete frontend UI for LoyaltyBox – Customer Loyalty Rewards System, with all customer and admin pages in a consistent premium design.

Context

Customers find a unique reward code inside product boxes and enter it on the website to earn loyalty points, which they can redeem for rewards. There are two user types: Customer and Admin (Factory Owner).

Technology:

HTML, CSS, vanilla JavaScript
Basic PHP for page structure and reusable components
No frontend frameworks, no Bootstrap, no Tailwind CSS

This is a small college assignment. The UI should look professional, but the code must stay simple and beginner-friendly.

Design Requirements
Professional color combination and a clean, consistent typography system
Modern cards with subtle shadows and rounded corners
Proper spacing and alignment
Attractive buttons, forms, tables and navigation
Simple hover effects and transitions
Responsive for desktop, tablet and mobile
Consistent styling across all pages
No excessive animations or unnecessary decoration
Customer Pages
Login: email and password fields, login button, link to registration.
Registration: name, email, mobile number and password fields, register button, link to login.
Dashboard: welcome section, current points, total codes claimed, total rewards redeemed, recent transactions, quick action buttons.
Claim Reward Code: code input, submit button, sample success and error messages.
Rewards: reward cards showing name, description, required points and redeem button, plus the customer's current points.
Points History: earned and deducted points with date, description and points.
Redemption History: redeemed rewards with points used, date and status.
Profile: customer information and an edit profile interface.
Admin Pages
Login
Dashboard: total customers, products, codes generated, codes claimed, points distributed, pending redemptions, recent activities, and simple charts if useful.
Customer Management: customer list, search and filter, customer details.
Product Management: product list, add product form, edit and delete actions.
Product Code Management: product selection, number of codes to generate, display of generated codes, claimed and unused codes.
Reward Management: reward list, add reward form, edit and delete actions.
Redemption Management: redemption requests with reward, points and status, plus approve and reject buttons.
Transactions: all points transactions with search and filter.
Profile
Layout Requirements
Customer layout: sidebar navigation, top navigation bar, main content area, dashboard cards, responsive mobile navigation.
Admin layout: separate admin sidebar, admin top navigation, dashboard statistics, data tables and management forms, responsive layout.
Constraints
Frontend UI only.
No database operations, no MySQL connection, no connection files, no mysqli or PDO.
No real login or registration, no real reward code verification, no real points calculations.
Use realistic dummy data.
Buttons may have basic frontend interactions but must not pretend a real backend operation completed.
Use simple HTML, CSS, JavaScript and PHP, avoiding advanced PHP concepts.
Do not change the approved database structure.
Keep code understandable for a beginner.
Expected Output
All required frontend pages.
A consistent customer dashboard layout.
A separate admin dashboard layout.
Reusable header, sidebar, navbar and footer components where appropriate.
A shared CSS file.
JavaScript only for basic UI interactions.
Files organized inside the existing project folder structure.
All navigation links pointing to the correct pages.
Pages that work locally using XAMPP.
Complete code for every created or modified file.
Important Instructions
Do not start backend development, connect the database or redesign the database.
Do not unnecessarily modify existing project planning files.
Keep the UI consistent across every page.
Review the approved project folder structure before creating files, and use the SQL file only as a reference.
First explain the files you plan to create or modify. Then develop the UI in manageable parts and provide complete code for each file.

Prompt 3: Backend Functionality
Role

You are a PHP backend developer experienced in building simple web applications using Core PHP and MySQL.

Objective

Implement the backend functionality for the existing LoyaltyBox – Customer Loyalty Rewards System.

Context

Customers receive a unique reward code inside each product box, enter it on the website to earn points, and later redeem points for rewards. User types are Customer and Admin (Factory Owner).

The project already has:

A project folder structure
A MySQL database structure in loyaltybox.sql
Customer and admin frontend UI pages

Technology: Core PHP, MySQL, mysqli, PHP sessions, HTML, CSS, JavaScript.

Requirements

1. Customer Registration and Login

Register with name, email, mobile number and password.
Check whether the email already exists.
Hash passwords with password_hash() and verify with password_verify().
Use PHP sessions for login, and add logout.
Prevent unauthorized access to customer pages.

2. Admin Login

Authenticate using stored credentials with password hashing.
Maintain separate admin sessions.
Prevent customers from accessing admin pages.

3. Customer Dashboard

Show customer name, current points, total claimed codes, total redeemed rewards and recent transactions.

4. Product Code Claiming

Check that the code exists and has not been claimed.
If valid and unused, mark it as claimed and associate it with the logged-in customer.
Award the product's points and record the transaction.
Prevent duplicate claims.

5. Rewards

Display available rewards and required points.
Check the customer's balance before redemption.
Deduct points after a valid redemption.
Create a redemption record and record the deduction in transaction history.

6. Customer Profile

Display details, allow basic editing, and allow password changes with proper verification.

7. Admin Dashboard

Show total customers, products, generated codes, claimed codes, points distributed and pending redemptions.

8. Customer Management

List and search customers, view details, points and activity.

9. Product Management

Add, edit and display products, and delete when appropriate.

10. Product Code Management

Generate unique codes for a selected product and quantity.
Store them in the database and prevent duplicates.
Display claimed and unused codes.

11. Reward Management

Add, edit, delete or deactivate rewards, and display available rewards.

12. Redemption Management

Display redemption requests.
Approve or reject pending requests and update status.
Do not refund points multiple times or incorrectly when rejecting.

13. Transaction Management

Display points transactions, earned and deducted points, descriptions and dates.
Constraints
Simple Core PHP only, with mysqli, basic functions, if-else, loops and sessions.
No Laravel, PDO, Composer or MVC architecture.
Do not unnecessarily change the existing frontend design.
Do not create a new database structure. Follow loyaltybox.sql.
Use prepared statements for all queries.
Validate user input and escape displayed data with htmlspecialchars().
Use database transactions for multi-step operations such as claiming codes and redeeming rewards.
Prevent unauthorized access and duplicate operations.
Keep code understandable for a beginner.
Expected Output
Backend functionality for all existing pages.
PHP processing files where required.
Forms connected to their PHP processing logic.
Session-based authentication.
Product code verification.
Reward points calculations.
Reward redemption.
Admin management functionality.
Complete code for every created or modified file.
An explanation of where each file belongs in the project folder.
Important Instructions
Review the existing project files and loyaltybox.sql before writing code.
Do not assume table or column names. Use the actual SQL structure.
Reuse existing UI pages and designs, and avoid duplicate files.
If the database structure does not support a required operation, explain the issue before changing anything.
Develop in manageable modules and test each before moving on.
Do not implement the database connection in this stage. Use the existing connection file if available; otherwise clearly mark where it is required.
Do not regenerate the entire project.

Prompt 4: Database Connection
Role

You are a PHP developer experienced in connecting simple PHP applications with MySQL databases using basic mysqli.

Objective

Create a working MySQL database connection for the existing LoyaltyBox system using PHP and mysqli.

Context

LoyaltyBox is a small college project built with Core PHP, HTML, CSS, JavaScript, MySQL, phpMyAdmin and XAMPP. The database structure is already in loyaltybox.sql, which will be imported into phpMyAdmin before running the application.

Requirements

1. Database Connection

Create db.php using mysqli_connect().
Use default XAMPP settings:
Host: localhost
Username: root
Password: empty
Database name: the exact name defined in loyaltybox.sql
Set character encoding to utf8mb4.
Handle connection errors.

2. Database Configuration

Keep connection details in one place so they are easy to change.
Do not repeat connection details in other PHP files.

3. Project Integration

Place db.php in the appropriate location in the existing project structure.
Use require_once wherever database access is needed.
Use the same connection variable throughout the project.
Check existing PHP files and update their connection references if necessary.
Avoid multiple database connections.

4. Database Testing

Create a temporary test_db.php that shows a simple success or failure message.
Explain how to run it through localhost using XAMPP.
Explain that the test file should be deleted after successful testing.
Constraints
Basic Core PHP with mysqli, not PDO.
No Laravel, Composer or frameworks.
Do not create a new database or generate SQL tables.
Do not modify the existing database structure.
Do not rewrite frontend or backend functionality.
No unnecessary configuration systems.
Keep code beginner-friendly.
Expected Output
Complete db.php code.
Complete test_db.php code.
Where both files should be placed.
Instructions to import loyaltybox.sql through phpMyAdmin.
Instructions to configure the database name.
Instructions to test the connection through XAMPP.
How other PHP files should include db.php.
Complete updated code for existing files if connection integration is required.
Important Instructions
First inspect the existing project folder structure.
Read loyaltybox.sql to identify the exact database name.
Check whether a connection file already exists. If one is working, review it before replacing anything.
Do not create duplicate connection files, change unrelated files or regenerate the project.
Provide complete code for every file you create or modify.
Explain each important step in simple language.
