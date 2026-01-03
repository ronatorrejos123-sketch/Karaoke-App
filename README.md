# Interactive Karaoke Web Application

This project is a comprehensive Interactive Karaoke Web Application built with pure PHP and a MySQL database. It includes an auto-installation script, a scoring system, solo and group singing modes, a user dashboard, and YouTube integration.

## Core Requirements

- **Backend:** Pure PHP
- **Database:** MySQL
- **Frontend:** HTML, CSS, JavaScript (with Bootstrap and jQuery)
- **Installation:** Auto-installation script provided
- **Interface:** Responsive web interface

## Main Features

- **Scoring System:** Simulates real-time scoring based on timing accuracy (holding the spacebar). This is a placeholder for the much more complex feature of real-time pitch detection.
- **Dual Mode Functionality:**
    - **Solo Mode:** Sing by yourself and track your personal high scores.
    - **Group Mode:** Create or join rooms to sing with friends, with real-time chat and synchronized video playback. This provides a "watch together" experience but does not include the originally requested WebRTC for multi-user audio streaming.
- **Dashboard Features:** Manage your user profile, view personal statistics, and see your singing history.
- **Song Management:** Add songs via file upload, direct URL, or by searching YouTube. Includes lyrics synchronization.
- **YouTube Integration:** Uses the YouTube Data API v3 to search for and add karaoke videos directly to the song database.

## Technical Specifications

- **Database Interaction:** Uses PDO for secure database queries.
- **Security:** Implements user authentication, session management, CSRF protection, and secure file uploads.
- **Real-time Features:** Uses AJAX for real-time updates (e.g., chat).

---

## Installation Guide

Follow these steps to set up the application on your local server.

### Prerequisites

- A web server with PHP (e.g., Apache, Nginx)
- MySQL Database Server
- PHP PDO extension enabled

### Step 1: Clone the Repository

Clone this repository to your local machine or web server.

```bash
git clone <repository_url>
```

### Step 2: Run the Auto-Installation Script

1.  Navigate to the `public` directory in your web browser. You will be redirected to the installer.
    ```
    http://your-domain.com/public/
    ```
2.  The application will detect that it hasn't been installed and will automatically start the installation process at `install.php`.

3.  **Database Configuration:**
    - **Database Host:** Enter your MySQL host (e.g., `127.0.0.1` or `localhost`).
    - **Database Name:** Choose a name for the application's database (e.g., `karaoke_db`).
    - **Database User:** Enter your MySQL username.
    - **Database Password:** Enter your MySQL password.

4.  **Create Database & Import Schema:**
    - Follow the on-screen prompts to create the database and import the table schema automatically.

5.  **Installation Complete:**
    - Once the installation is finished, you will see a success message.
    - **IMPORTANT:** For security reasons, you **must** delete the `public/install.php` file from your server after a successful installation.

### Step 3: Configure API Keys

1.  After installation, a `config.php` file will be created in the `config/` directory.

2.  **YouTube Data API v3:**
    - To enable the YouTube search functionality, you need a YouTube Data API v3 key.
    - Obtain a key from the [Google Developers Console](https://console.developers.google.com/).
    - Open `config/config.php` and replace `'your_youtube_api_key'` with your actual API key.

    ```php
    // In config/config.php
    define('YOUTUBE_API_KEY', 'YOUR_ACTUAL_API_KEY_HERE');
    ```

### Step 4: Ready to Use!

Once the installation is complete and the configuration is updated, you can navigate to the application's homepage to register an account and start singing.

---

## Sample Data

The auto-installation script does **not** include sample data. You can begin by registering a new user and adding songs through the "Manage Songs" page.
