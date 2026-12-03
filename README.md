# ⚽ MSU-ZS Football Academy

MSU-ZS Football Academy (Mindanao State University - Zamboanga Sibugay) is a modern, gamified web and mobile football training platform designed for youth players, academy coaches, and administrators. It features interactive tactical pitch planning, tier progression, drills, real-time messaging, and Firebase-powered real-time synchronization.

---

## 🌟 Key Features

- **Gamified Training Journey**:
  - Skill tiers: Easy, Medium, Hard, and Elite.
  - Video and diagram-based football lessons and drills.
  - XP progression and dynamic rank badges.
- **Interactive Tactics Pitch Board**:
  - Full-featured drag-and-drop tactical pitch for coaches and players.
  - Save, load, and preview custom tactical formations and plays.
- **Real-Time Communication**:
  - Player-to-coach direct chat and team group discussions.
  - Live presence tracking and message notifications.
- **Coach Portal**:
  - Review and approve player tier upgrade requests.
  - Manage drills, lessons, and roster performances.
- **Authentication & Security**:
  - Standard username/password registration with password hashing.
  - Social Sign-In with Google and Facebook via Firebase Authentication.
  - Role-based authorization for players, coaches, and admins.
- **Hybrid Database Architecture**:
  - Local MySQL relational database for fast querying and persistence.
  - Google Cloud Firestore real-time synchronization.

---

## 🚀 Tech Stack

- **Backend**: PHP 8.x, MySQL (XAMPP / MariaDB), Apache
- **Cloud & Real-time**: Google Firebase (Authentication, Cloud Firestore)
- **Frontend**: HTML5, CSS3 (Glassmorphism UI, Responsive Design), Vanilla JavaScript (ES Modules)
- **Icons & Fonts**: FontAwesome, Google Fonts (Montserrat, Plus Jakarta Sans, Caveat)

---

## ⚙️ Getting Started

### 1. Requirements
- [XAMPP](https://www.apachefriends.org/) with PHP 8.1+ and MySQL.
- Apache running on port `80` and MySQL on port `3306`.

### 2. Installation
1. Clone or copy the project into your local server root:
   ```bash
   c:\xampp\htdocs\kickstart
   ```
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open your browser and run the automated database setup:
   ```text
   http://localhost/kickstart/backend/setup_db.php
   ```
4. Access the web app:
   ```text
   http://localhost/kickstart/
   ```

---

## 📄 License
This project is for educational and training purposes. All rights reserved.
