Online Event Managment System 
1. Project Overview
The online Event Managment System is a web based application developed for the IPR 622 assigment. it allows registred users to manage events, search for events and other users, view user profilea , and communication through ptivate messages.

2. Technologies Used 
. Frontend- HTML5, CSS3 and Javascript
.Backend- PHP
.Database- MYSQL
. local development Server- XAMMP with Apache and  MYSQL
.Database connection- PHP PDO

3. Project Features
 The application includes the following features:

 . user registration and login.
 . Session based authentication and logout.
 .password reset functionality.
 . event creation , editing and deletion.
 . Evevt search.
 . User search.
 . Viewing another user's profile.
 . Private messaging between registered users.
 . Database storage using MYSQL.

 Profile-picture uploads , profile updates and other features should be tested before submission.
 
 4. Installation Instructions

 1. Install XAMPP on your computer.
 2. Start Apache and MYSQL from the XAMPP Control panel.
 3. Copy the project folder into the XAMPPhtdocs directory.
 4. Open phpMyAdmin at http://localhost/phpmyadmin/.
 5. Create a database named event_management, if it does not already exist.
 6. Select a database and use the Import tab to import the supplied event_managment.sql file.
 7. Check the database settings in includes/db.php. The default local settings used by this project are:

Host: localhost

Database: event_management

Username: root

Password: blank (the default XAMPP configuration)

8. Open the application at http://localhost/EVENT_MANAGMENT_SYSTEM/register.php
If your MySQL username or password differs from these defaults, update the connection settings accordingly
5. How to Use the System

Registration and Login

Register a user account and log in with the registered credentials.

Event Management

Use the dashboard to view available events. Create an event, edit an existing event, or delete an event as required.

Search

Use the event search to find events and the user search to find registered users.

User Profiles

Open another user's profile from the search results to view their available profile information.

Private Messaging

Open the Private Messages page, select another registered user, write a message and click Send Message. Log in as the recipient to view the conversation.

Logout

Use the logout option to end the current session.

6. Project Folder Structure

The project contains the PHP application files, shared database connection, CSS, JavaScript, uploads and database export. The submission should also include a screenshots folder.

Example structure:

EVENT_MANAGMENT/
├── includes/
│   └── db.php
├── CSS/
│   └── style.css
├── js/
├── uploads/
├── database/
│   └── event_management.sql
├── screenshots/
├── README.md
├── login.php
├── register.php
├── dashboard.php
├── search_events.php
├── search_user.php
├── view_profile.php
├── messages.php
├── forgot_password.php
└── reset_password.php

The exact filenames may vary depending on the files included in the final project. Include all PHP files required by the application.

7. Security Considerations

Use prepared statements for database queries.

Hash passwords before storing them.

Escape user-generated content before displaying it.

Validate submitted form data.

Restrict protected pages to authenticated users.

Restrict private messages to their sender and recipient.

Validate uploaded files before saving them.

8. Testing

The following features have been tested during development:

User registration and login.

Event creation, editing and deletion.

Event search.

User search after correcting the page filename.

Private messaging between two user accounts.

Access restrictions after logout.

Other required features should be tested and documented with screenshots before final submission.

9. Submission Contents

The final ZIP file should contain:

All PHP, CSS and JavaScript source files.

The includes, uploads and other required project folders.

The event_management.sql database export.

This README.md user guide.

A screenshots folder containing clearly labelled evidence of the required functionality.

screen shots 
<img width="1920" height="961" alt="image" src="https://github.com/user-attachments/assets/dbb3b81b-3b38-4439-b783-d524897b1cae" />
<img width="1920" height="901" alt="image" src="https://github.com/user-attachments/assets/2b60f2dc-3d4e-4ecb-be75-7a56a97bf982" />
<img width="1920" height="960" alt="image" src="https://github.com/user-attachments/assets/f0bd87ca-bd88-4340-87d1-64dca085ada4" />
<img width="1920" height="958" alt="image" src="https://github.com/user-attachments/assets/95b9b92d-859d-4e5f-9b44-5c281b3cff43" />
<img width="1920" height="961" alt="image" src="https://github.com/user-attachments/assets/f6b75ef7-2b4a-45cd-ae7d-89c70ddf57ec" />
<img width="1920" height="963" alt="image" src="https://github.com/user-attachments/assets/5c3cad03-5b68-4c63-a77b-82736f74c5dc" />







