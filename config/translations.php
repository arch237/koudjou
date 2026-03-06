<?php
// Language/Translation Configuration
// config/translations.php

$translations = [
    'en' => [
        // Navigation
        'dashboard' => 'Dashboard',
        'papers' => 'Papers',
        'quizzes' => 'Quizzes',
        'forum' => 'Forum',
        'messages' => 'Messages',
        'profile' => 'Profile',
        'results' => 'Results',
        'admin_panel' => 'Admin Panel',
        'administration' => 'Administration',
        'logout' => 'Logout',

        // Profile Page
        'profile_title' => 'My Profile',
        'profile_subtitle' => 'Manage your personal information and account settings',
        'edit_profile' => 'Edit Profile',
        'save_changes' => 'Save Changes',
        'reset' => 'Reset',
        'first_name' => 'First Name',
        'last_name' => 'Last Name',
        'email' => 'Email',
        'phone' => 'Phone',
        'country' => 'Country',
        'city' => 'City',
        'expertise' => 'Expertise',
        'bio' => 'Bio',
        'change_avatar' => 'Change',
        'online' => 'Online',
        'offline' => 'Offline',

        // Stats
        'papers_published' => 'Papers Published',
        'quizzes_completed' => 'Quizzes Completed',
        'avg_score' => 'Avg Score',
        'quiz_attempts' => 'Quiz Attempts',

        // Messages
        'messages_title' => 'Messages',
        'new_message' => 'New Message',
        'no_conversations' => 'No conversations yet',
        'start_chatting' => 'Start a conversation with other users!',
        'start_chat_btn' => 'Start Chatting',
        'select_recipient' => 'Select Recipient',
        'choose_user' => 'Choose a user...',
        'message' => 'Message',
        'send_message' => 'Send Message',
        'type_message' => 'Type a message...',
        'cancel' => 'Cancel',

        // Online Users
        'online_users' => 'Online Users',

        // Settings
        'language' => 'Language',
        'theme' => 'Theme',
        'dark_mode' => 'Dark Mode',
        'light_mode' => 'Light Mode',
        'settings' => 'Settings',

        // Placeholders
        'tell_about_yourself' => 'Tell us about yourself...',
        'machine_learning' => 'e.g., Machine Learning, Data Science',
    ],
    'fr' => [
        // Navigation
        'dashboard' => 'Tableau de bord',
        'papers' => 'Articles',
        'quizzes' => 'Questionnaires',
        'forum' => 'Forum',
        'messages' => 'Messages',
        'profile' => 'Profil',
        'results' => 'Résultats',
        'admin_panel' => 'Panneau d\'administration',
        'administration' => 'Administration',
        'logout' => 'Déconnexion',

        // Profile Page
        'profile_title' => 'Mon Profil',
        'profile_subtitle' => 'Gérer vos informations personnelles et paramètres de compte',
        'edit_profile' => 'Modifier le Profil',
        'save_changes' => 'Enregistrer les modifications',
        'reset' => 'Réinitialiser',
        'first_name' => 'Prénom',
        'last_name' => 'Nom de famille',
        'email' => 'Email',
        'phone' => 'Téléphone',
        'country' => 'Pays',
        'city' => 'Ville',
        'expertise' => 'Expertise',
        'bio' => 'Biographie',
        'change_avatar' => 'Changer',
        'online' => 'En ligne',
        'offline' => 'Hors ligne',

        // Stats
        'papers_published' => 'Articles publiés',
        'quizzes_completed' => 'Questionnaires complétés',
        'avg_score' => 'Score moyen',
        'quiz_attempts' => 'Tentatives de quiz',

        // Messages
        'messages_title' => 'Messages',
        'new_message' => 'Nouveau message',
        'no_conversations' => 'Aucune conversation encore',
        'start_chatting' => 'Commencer une conversation avec d\'autres utilisateurs!',
        'start_chat_btn' => 'Commencer à chatter',
        'select_recipient' => 'Sélectionner un destinataire',
        'choose_user' => 'Choisir un utilisateur...',
        'message' => 'Message',
        'send_message' => 'Envoyer le message',
        'type_message' => 'Tapez votre message...',
        'cancel' => 'Annuler',

        // Online Users
        'online_users' => 'Utilisateurs en ligne',

        // Settings
        'language' => 'Langue',
        'theme' => 'Thème',
        'dark_mode' => 'Mode sombre',
        'light_mode' => 'Mode clair',
        'settings' => 'Paramètres',

        // Placeholders
        'tell_about_yourself' => 'Parlez-nous de vous...',
        'machine_learning' => 'par ex., Machine Learning, Data Science',
    ]
];

// Get current language from session or browser
function get_language() {
    if (isset($_SESSION['language'])) {
        return $_SESSION['language'];
    }
    if (isset($_COOKIE['language'])) {
        return $_COOKIE['language'];
    }
    // Default to English
    return 'en';
}

// Get translation
function __($key, $lang = null) {
    global $translations;
    if ($lang === null) {
        $lang = get_language();
    }
    return $translations[$lang][$key] ?? $key;
}

// Set language
function set_language($lang) {
    $_SESSION['language'] = $lang;
    setcookie('language', $lang, time() + (365 * 24 * 60 * 60), '/');
}

// Get theme preference
function get_theme() {
    if (isset($_SESSION['theme'])) {
        return $_SESSION['theme'];
    }
    if (isset($_COOKIE['theme'])) {
        return $_COOKIE['theme'];
    }
    return 'light';
}

// Set theme
function set_theme($theme) {
    $_SESSION['theme'] = $theme;
    setcookie('theme', $theme, time() + (365 * 24 * 60 * 60), '/');
}
?>