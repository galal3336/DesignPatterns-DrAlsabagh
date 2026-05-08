# 🚀 Design Patterns Project - Dr. Al-Sabagh (FCAI KFS)

<div align="center">
  <img src="assets/main/kfs.png" alt="KFS Logo" width="120">
  <h3><b>FCAI KFS Project Gallery</b></h3>
  <p>An integrated and advanced platform for documenting and displaying the innovations of Faculty of Artificial Intelligence students.</p>
</div>

---

## 📝 Overview
The **AIKFS** platform is the official interface for displaying and documenting graduation projects and term work for students at the Faculty of Artificial Intelligence, Kafrelsheikh University. The platform is designed to be a bridge between student creativity and the labor market, providing an interactive environment to showcase software systems, hardware innovations, and embedded systems.

---

## ✨ Key Features
- **💎 Premium User Experience**: An interface based on the concept of Glassmorphism with full support for interactive animation (AOS) and Responsive Design.
- **🌍 Multi-language Support**: A dynamic translation system supporting Arabic, English, and German.
- **📊 Smart Statistics System**: Live display of the numbers of projects, students, and awards achieved.
- **📥 Flexible Project Submission**: Allows students to upload their project details, gallery images, GitHub links, and team members.
- **🛡️ High Security**: Protection against SQL Injection via Prepared Statements, Session Security, and XSS handling.

---

## 🏗️ Engineering Design & Design Patterns
The project was built following the **Clean Code** methodology and using design patterns that ensure scalability and maintainability:

### 1. **Front Controller Pattern**
Core files (such as `index.php`, `projects.php`) act as unified entry points that process program logic before calling the view, making request management easier.

### 2. **Singleton Pattern (Database Management)**
The `config.php` file is used to ensure a single, unified connection to the database via a PDO object, which improves resource consumption and prevents redundant connections.

### 3. **Strategy Pattern (Language Localization)**
Language logic is separated in `includes/lang.php` where the translation array `$t` is switched dynamically based on the session state or user selection, making it easy to add new languages in the future without modifying the core code.

### 4. **Template Method Pattern**
Using a unified structure for recurring components (such as the Navbar and Footer) across pages, ensuring consistency of visual identity and ease of central modification.

### 5. **Separation of Concerns (SoC)**
Settings (config), data (db.sql), logic (PHP blocks), and design (Tailwind CSS) have been separated to ensure ease of understanding and development.

---

## 💻 Tech Stack
- **Frontend**: `HTML5`, `Tailwind CSS`, `JavaScript (ES6+)`, `AOS Library`, `FontAwesome`.
- **Backend**: `PHP 8.x` (Pure PHP).
- **Database**: `MySQL` with `PDO` engine for security and speed.
- **Design Style**: `Glassmorphism UI`.

---

## 👥 Team Members
This project was proudly developed by a team of innovators:

| Name | Role / Specialty |
| :--- | :--- |
| **Galal Mohamed Zidan** | Lead Developer & Software Architect |
| **Lobna Saad Salah** | UI/UX Designer & Frontend Developer |
| **Abdelrahman Mostafa Hafez** | Backend Specialist & Database Manager |
| **Reda Bilal Abou-Zeid** | Quality Assurance & Documentation |

---

## 🛠️ Setup
1. Clone the repository or download the files.
2. Import the `db.sql` file into your MySQL server.
3. Modify the connection data in `config.php`.
4. Start the server (XAMPP / Laragon) and enjoy!

---

<div align="center">
  <p>Developed with love to support the journey of innovation at Kafrelsheikh University ❤️</p>
  <b>Kafrelsheikh University - Faculty of Artificial Intelligence 2026</b>
</div>
