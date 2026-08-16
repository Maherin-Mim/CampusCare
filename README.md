# CampusCare

CampusCare is a web-based campus management system designed to streamline communication and operations between students, staff, and administrators.

---

##  Requirements
Before running this project, make sure you have the following installed:
* **XAMPP / WAMP** (PHP & MySQL Server)
* Web Browser (Chrome, Firefox, Edge, etc.)

---

##  How to Run the Project Locally

Follow these steps to set up and run CampusCare on your local machine:

### 1. Download/Clone the Repository
* Download the project zip file or clone it to your local environment.
* Move the project folder inside your XAMPP server's `htdocs` directory:
  ```text
  C:\xampp\htdocs\CampusCare

### 2. Start XAMPP Server
Open the XAMPP Control Panel.

Start both Apache and MySQL modules.

### 3. Import Database
Open your browser and go to: http://localhost/phpmyadmin

Create a new database named campuscare (or check config.php for the database name).

Click on the newly created database and go to the Import tab.

Choose the .sql file included in this repository and click Go to import tables.

### 4. Configure Database Connection
Open config.php (or your database configuration file) and verify the credentials:

PHP
$host = "localhost";
$user = "root";
$password = "";
$database = "campuscare"; // Ensure this matches your database name

### 5. Access the Website
Open your browser and search using the following URLs:

Main Website / Student Portal: http://localhost/CampusCare

Admin Portal: http://localhost/CampusCare/admin

Staff Portal: http://localhost/CampusCare/staff

 ### Roles & Access
Admin: System control, user management, and dashboards.

Staff: Handle specific operations and queries.

Student: Request care services, view updates, and track status.


