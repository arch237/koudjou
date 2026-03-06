<?php
// Koudjou Platform - Home Page
// This page serves as the main landing page for the Koudjou Platform
// All navigation and CTA buttons properly link to their destinations

session_start();
$current_page = 'home';

// Include translations
require_once 'config/translations.php';

// Handle language switching from URL
if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'fr'])) {
    $_SESSION['lang'] = $_GET['lang'];
    // Redirect to clean URL
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

// Get current language from session or default to English
$lang = $_SESSION['lang'] ?? 'en';
$__ = function($key) use ($lang) {
    return $translations[$lang][$key] ?? $key;
};

// Handle theme switching from URL (optional)
if (isset($_GET['theme']) && in_array($_GET['theme'], ['light', 'dark'])) {
    $_SESSION['theme'] = $_GET['theme'];
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

// Get current theme from session or default to light
$theme = $_SESSION['theme'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="<?php echo $lang; ?>" class="<?php echo $theme === 'dark' ? 'dark-mode' : ''; ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Koudjou Platform - Academic Excellence Hub</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="preload" href="assets/css/unified.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
  <link rel="preload" href="assets/css/animations-enhanced.css" as="style" onload="this.onload=null;this.rel='stylesheet'">
  <noscript><link rel="stylesheet" href="assets/css/unified.css"><link rel="stylesheet" href="assets/css/animations-enhanced.css"></noscript>
  <style>
    /* ----- RESET & GLOBAL ----- */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    :root {
      --primary: #6b47b5;        /* deep purple */
      --secondary: #9f7aea;       /* soft lavender */
      --accent: #f6ad55;          /* warm orange / #FFB347 */
      --success: #38a169;
      --text-dark: #1a202c;
      --text-light: #4a5568;
      --border: #e2e8f0;
      --light: #f7fafc;
      --dark: #0f0f1a;
      --gradient-1: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
      --gradient-2: linear-gradient(135deg, #2D1B69 0%, #667EEA 100%);
    }

    body {
      background: #ffffff;
      color: var(--text-dark);
      font-family: system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
      line-height: 1.5;
      overflow-x: hidden;
    }

    .container {
      max-width: 1280px;
      margin: 0 auto;
      padding: 0 2rem;
    }

    /* ----- TYPOGRAPHY & UTILITY ----- */
    h1 { font-size: 3rem; font-weight: 700; line-height: 1.2; }
    h2 { font-size: 2.5rem; font-weight: 600; }
    h3 { font-size: 1.5rem; font-weight: 600; }
    .section-subtitle {
      color: var(--accent);
      font-weight: 600;
      font-size: 0.95rem;
      text-transform: uppercase;
      letter-spacing: 1px;
      margin-bottom: 0.5rem;
    }
    .btn {
      display: inline-block;
      padding: 0.8rem 2rem;
      border-radius: 50px;
      font-weight: 600;
      text-decoration: none;
      transition: all 0.3s ease;
      border: 2px solid transparent;
      text-align: center;
      cursor: pointer;
    }
    .btn-primary {
      background: var(--gradient-1);
      color: white;
      box-shadow: 0 10px 20px -8px rgba(107,71,181,0.4);
    }
    .btn-primary:hover {
      transform: translateY(-3px);
      box-shadow: 0 16px 25px -10px rgba(107,71,181,0.5);
    }
    .btn-primary-light {
      background: white;
      color: var(--primary);
      border: 2px solid var(--primary);
    }
    .btn-primary-light:hover {
      background: var(--primary);
      color: white;
    }
    .btn-outline-light {
      background: transparent;
      border: 2px solid white;
      color: white;
    }
    .btn-outline-light:hover {
      background: white;
      color: var(--primary);
    }

    /* ----- ANIMATED BACKGROUND (floating shapes) ----- */
    .animated-bg {
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      z-index: -1;
      pointer-events: none;
      overflow: hidden;
    }
    .animated-shape {
      position: absolute;
      border-radius: 50%;
      filter: blur(60px);
      opacity: 0.5;
      animation: float 20s infinite alternate ease-in-out;
    }
    .shape1 {
      width: 500px; height: 500px;
      top: -150px; left: -100px;
      background: rgba(107,71,181,0.2);
    }
    .shape2 {
      width: 450px; height: 450px;
      bottom: 0; right: -100px;
      background: rgba(159,122,234,0.2);
      animation-delay: -5s;
    }
    .shape3 {
      width: 600px; height: 600px;
      top: 30%; left: 40%;
      background: rgba(246,173,85,0.15);
      animation-duration: 25s;
      animation-delay: -2s;
    }
    @keyframes float {
      0% { transform: translate(0,0) scale(1); }
      100% { transform: translate(4%, 6%) scale(1.05); }
    }

    /* randomly moving colored bubbles */
    .bubble {
      position: absolute;
      bottom: -150px;
      border-radius: 50%;
      opacity: 0.4;
      pointer-events: none;
      animation-name: rise;
      animation-timing-function: linear;
      animation-iteration-count: infinite;
    }

    @keyframes rise {
      0% {
        transform: translateY(0) translateX(0) scale(1);
      }
      100% {
        transform: translateY(-120vh) translateX(var(--x-move)) scale(1.2);
      }
    }

    /* ----- HEADER / NAVIGATION (fixed) ----- */
    header {
      background: rgba(255,255,255,0.85);
      backdrop-filter: blur(12px);
      box-shadow: 0 4px 20px rgba(0,0,0,0.02);
      position: fixed;
      width: 100%;
      top: 0;
      z-index: 100;
    }
    .navbar {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 1rem 0;
      flex-wrap: wrap;
    }
    .logo {
      font-size: 1.8rem;
      font-weight: 700;
      background: var(--gradient-1);
      -webkit-background-clip: text;
      background-clip: text;
      color: transparent;
      text-decoration: none;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }
    .logo i {
      color: var(--accent);
      font-size: 2rem;
    }
    .nav-menu {
      display: flex;
      gap: 2rem;
      list-style: none;
    }
    .nav-link {
      text-decoration: none;
      color: var(--text-dark);
      font-weight: 500;
      transition: color 0.2s;
    }
    .nav-link:hover { color: var(--primary); }
    .navbar-actions { display: flex; gap: 0.8rem; }
    .btn-icon {
      background: none;
      border: 2px solid var(--primary);
      color: var(--primary);
      width: 40px;
      height: 40px;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: all 0.3s ease;
      font-size: 1rem;
    }
    .btn-icon:hover {
      background: var(--primary);
      color: white;
      transform: scale(1.05);
    }

    /* Dropdown Styles */
    .dropdown { position: relative; }
    .dropdown-toggle {
      display: flex;
      align-items: center;
      gap: 0.5rem;
      background: none;
      border: 2px solid var(--primary);
      color: var(--primary);
      padding: 0.5rem 1rem;
      border-radius: 25px;
      cursor: pointer;
      transition: all 0.3s ease;
      font-size: 0.9rem;
      font-weight: 500;
    }
    .dropdown-toggle:hover {
      background: var(--primary);
      color: white;
    }
    .dropdown-menu {
      position: absolute;
      top: 100%;
      right: 0;
      background: white;
      border-radius: 10px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      min-width: 150px;
      opacity: 0;
      visibility: hidden;
      transform: translateY(-10px);
      transition: all 0.3s ease;
      z-index: 1000;
      border: 1px solid var(--border);
    }
    .dropdown.active .dropdown-menu {
      opacity: 1;
      visibility: visible;
      transform: translateY(0);
    }
    .dropdown-item {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      padding: 0.75rem 1rem;
      color: var(--text-dark);
      text-decoration: none;
      transition: background 0.2s;
      border-radius: 8px;
      margin: 0.25rem;
    }
    .dropdown-item:hover {
      background: var(--light);
    }
    .dropdown-item.active {
      background: var(--primary);
      color: white;
    }
    .dropdown-item i { width: 16px; }

    .toggle-menu {
      display: none;
      background: none;
      border: none;
      font-size: 2rem;
      color: var(--primary);
      cursor: pointer;
    }

    .toggle-actions {
      display: none;
      background: none;
      border: 2px solid var(--primary);
      color: var(--primary);
      width: 40px;
      height: 40px;
      border-radius: 50%;
      cursor: pointer;
      font-size: 1rem;
      margin-left: 8px;
    }

    .toggle-actions:hover {
      background: var(--primary);
      color: white;
    }

    /* ----- HERO SECTION (full style) ----- */
    .hero {
      padding-top: 140px;
      padding-bottom: 80px;
      background: linear-gradient(135deg, #F7FAFC 0%, #EDF2F7 100%);
      position: relative;
      overflow: hidden;
    }
    .hero::after {
      content: '';
      position: absolute;
      top: 0; right: -10%;
      width: 500px; height: 500px;
      background: radial-gradient(circle, rgba(107,71,181,0.12) 0%, transparent 70%);
      border-radius: 50%;
      z-index: 1;
    }
    .hero-content {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 4rem;
      align-items: center;
      position: relative;
      z-index: 5;
    }
    .hero-text h1 { color: var(--text-dark); margin-bottom: 1.5rem; animation: fadeInUp 0.8s ease; }
    .hero-text p { font-size: 1.1rem; margin-bottom: 2rem; line-height: 1.8; color: #2d3748; animation: fadeInUp 0.8s ease 0.2s backwards; }
    .hero-cta { display: flex; gap: 1rem; flex-wrap: wrap; animation: fadeInUp 0.8s ease 0.4s backwards; }

    /* phone mockup - Modern Smartphone */
    .hero-image { 
      position: relative; 
      display: flex; 
      justify-content: center; 
      align-items: center;
      perspective: 1000px;
    }
    
    .phone-mockup {
      width: 300px;
      height: 620px;
      background: #000;
      border-radius: 45px;
      padding: 12px;
      box-shadow: 
        0 0 0 8px #1a1a1a,
        0 0 0 10px #111,
        0 20px 60px rgba(0,0,0,0.3),
        inset 0 0 0 1px rgba(255,255,255,0.2);
      position: relative;
      animation: phoneFloat 4s ease-in-out infinite, phoneRotate 6s ease-in-out infinite;
      transform-style: preserve-3d;
    }
    
    .phone-mockup::before {
      content: '';
      position: absolute;
      top: 0;
      left: 50%;
      transform: translateX(-50%);
      width: 160px;
      height: 28px;
      background: #000;
      border-radius: 0 0 25px 25px;
      z-index: 10;
      box-shadow: inset 0 0 10px rgba(0,0,0,0.8);
    }
    
    .phone-mockup::after {
      content: '';
      position: absolute;
      bottom: 8px;
      left: 50%;
      transform: translateX(-50%);
      width: 120px;
      height: 4px;
      background: #333;
      border-radius: 2px;
      z-index: 10;
    }
    
    .phone-screen {
      width: 100%;
      height: 100%;
      background: linear-gradient(135deg, #667EEA 0%, #764BA2 100%);
      border-radius: 40px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      color: white;
      text-align: center;
      padding: 2rem 1rem;
      overflow: hidden;
      position: relative;
    }
    
    .phone-screen::before {
      content: '';
      position: absolute;
      top: 30%;
      right: -30%;
      width: 300px;
      height: 300px;
      background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
      border-radius: 50%;
      animation: phonePulse 3s ease-in-out infinite;
    }
    
    .phone-screen::after {
      content: '';
      position: absolute;
      bottom: -20%;
      left: -20%;
      width: 250px;
      height: 250px;
      background: radial-gradient(circle, rgba(255,179,71,0.15) 0%, transparent 70%);
      border-radius: 50%;
      animation: phonePulseAlt 4s ease-in-out infinite;
    }
    
    .phone-screen-content {
      position: relative;
      z-index: 2;
      animation: phoneContentBounce 3s ease-in-out infinite;
    }
    
    .phone-screen-content i {
      font-size: 4rem;
      margin-bottom: 1.5rem;
      color: #FFB347;
      animation: phoneIconSpin 4s linear infinite;
    }
    
    .phone-screen-content h3 {
      font-size: 1.5rem;
      margin-bottom: 0.75rem;
      font-weight: 700;
      letter-spacing: 0.5px;
    }
    
    .phone-screen-content p {
      font-size: 0.95rem;
      color: rgba(255,255,255,0.9);
      margin-bottom: 2rem;
    }
    
    /* Phone Slideshow */
    .phone-slideshow {
      position: relative;
      width: 100%;
      height: 100%;
      overflow: hidden;
    }
    
    .phone-slide {
      position: absolute;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      opacity: 0;
      visibility: hidden;
      transition: all 0.5s ease;
      padding: 2rem 1rem;
    }
    
    .phone-slide.active {
      opacity: 1;
      visibility: visible;
    }
    
    .phone-header {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      margin-bottom: 1.5rem;
      padding-bottom: 1rem;
      border-bottom: 1px solid rgba(255,255,255,0.2);
    }
    
    .phone-header i {
      font-size: 1.5rem;
      color: #FFB347;
    }
    
    .phone-header h3 {
      font-size: 1.2rem;
      margin: 0;
      color: white;
    }
    
    .phone-interface {
      flex-grow: 1;
      display: flex;
      flex-direction: column;
      gap: 1rem;
    }
    
    /* Dashboard Interface */
    .dashboard-stats {
      display: grid;
      grid-template-columns: 1fr 1fr 1fr;
      gap: 0.5rem;
      margin-bottom: 1rem;
    }
    
    .stat-item {
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 0.25rem;
      padding: 0.5rem;
      background: rgba(255,255,255,0.1);
      border-radius: 8px;
      text-align: center;
    }
    
    .stat-item i {
      font-size: 1rem;
      color: #FFB347;
    }
    
    .stat-item span {
      font-size: 0.7rem;
      color: rgba(255,255,255,0.9);
    }
    
    .recent-activity {
      display: flex;
      flex-direction: column;
      gap: 0.5rem;
    }
    
    .activity-item {
      padding: 0.5rem;
      background: rgba(255,255,255,0.1);
      border-radius: 6px;
      font-size: 0.75rem;
      color: rgba(255,255,255,0.9);
    }
    
    /* Papers Interface */
    .paper-list {
      display: flex;
      flex-direction: column;
      gap: 0.75rem;
    }
    
    .paper-item {
      padding: 0.75rem;
      background: rgba(255,255,255,0.1);
      border-radius: 8px;
      border-left: 3px solid #FFB347;
    }
    
    .paper-title {
      font-size: 0.85rem;
      font-weight: 600;
      color: white;
      margin-bottom: 0.25rem;
    }
    
    .paper-meta {
      font-size: 0.7rem;
      color: rgba(255,255,255,0.7);
      margin-bottom: 0.25rem;
    }
    
    .paper-status {
      font-size: 0.7rem;
      padding: 0.2rem 0.5rem;
      border-radius: 10px;
      background: rgba(255,255,255,0.2);
      color: white;
      display: inline-block;
    }
    
    /* Quizzes Interface */
    .quiz-card {
      padding: 0.75rem;
      background: rgba(255,255,255,0.1);
      border-radius: 8px;
      margin-bottom: 0.5rem;
    }
    
    .quiz-card h4 {
      font-size: 0.9rem;
      color: white;
      margin: 0 0 0.5rem 0;
    }
    
    .quiz-progress {
      width: 100%;
      height: 4px;
      background: rgba(255,255,255,0.2);
      border-radius: 2px;
      margin-bottom: 0.5rem;
      overflow: hidden;
    }
    
    .progress-bar {
      height: 100%;
      background: linear-gradient(90deg, #FFB347, #FF8C00);
      border-radius: 2px;
      transition: width 0.3s ease;
    }
    
    .quiz-score {
      font-size: 0.75rem;
      color: rgba(255,255,255,0.8);
    }
    
    .quiz-options {
      display: flex;
      gap: 0.5rem;
      margin-top: 1rem;
    }
    
    .quiz-btn {
      flex: 1;
      padding: 0.5rem;
      border: none;
      border-radius: 6px;
      font-size: 0.75rem;
      font-weight: 600;
      cursor: pointer;
      transition: all 0.2s ease;
    }
    
    .quiz-btn {
      background: #FFB347;
      color: white;
    }
    
    .quiz-btn.secondary {
      background: rgba(255,255,255,0.2);
      color: white;
    }
    
    .quiz-btn:hover {
      transform: translateY(-1px);
    }
    
    /* Forum Interface */
    .forum-posts {
      display: flex;
      flex-direction: column;
      gap: 0.75rem;
    }
    
    .forum-post {
      padding: 0.75rem;
      background: rgba(255,255,255,0.1);
      border-radius: 8px;
    }
    
    .post-author {
      font-size: 0.8rem;
      font-weight: 600;
      color: #FFB347;
      margin-bottom: 0.25rem;
    }
    
    .post-title {
      font-size: 0.85rem;
      color: white;
      margin-bottom: 0.25rem;
    }
    
    .post-meta {
      font-size: 0.7rem;
      color: rgba(255,255,255,0.7);
    }
    
    /* Messages Interface */
    .message-list {
      display: flex;
      flex-direction: column;
      gap: 0.75rem;
    }
    
    .message-item {
      display: flex;
      align-items: center;
      gap: 0.75rem;
      padding: 0.75rem;
      background: rgba(255,255,255,0.1);
      border-radius: 8px;
    }
    
    .message-avatar {
      width: 32px;
      height: 32px;
      border-radius: 50%;
      background: #FFB347;
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 0.8rem;
      font-weight: 600;
      color: white;
    }
    
    .message-content {
      flex: 1;
    }
    
    .message-sender {
      font-size: 0.8rem;
      font-weight: 600;
      color: white;
      margin-bottom: 0.2rem;
    }
    
    .message-preview {
      font-size: 0.75rem;
      color: rgba(255,255,255,0.8);
      margin-bottom: 0.2rem;
    }
    
    .message-time {
      font-size: 0.65rem;
      color: rgba(255,255,255,0.6);
    }
    
    /* Slideshow Navigation */
    .slideshow-nav {
      position: absolute;
      bottom: 15px;
      left: 50%;
      transform: translateX(-50%);
      display: flex;
      gap: 0.5rem;
    }
    
    .slide-nav-btn {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      border: none;
      background: rgba(255,255,255,0.3);
      cursor: pointer;
      transition: all 0.3s ease;
    }
    
    .slide-nav-btn.active {
      background: #FFB347;
      transform: scale(1.2);
    }
    
    .slide-nav-btn:hover {
      background: rgba(255,255,255,0.5);
    }
    
    /* Phone Animations */
    @keyframes phoneFloat {
      0%, 100% { transform: translateY(0px) rotateX(0deg); }
      50% { transform: translateY(-20px) rotateX(-5deg); }
    }
    
    @keyframes phoneRotate {
      0% { transform: rotateZ(-5deg); }
      50% { transform: rotateZ(5deg); }
      100% { transform: rotateZ(-5deg); }
    }
    
    @keyframes phoneIconSpin {
      0% { transform: rotateY(0deg) scale(1); }
      50% { transform: rotateY(180deg) scale(1.1); }
      100% { transform: rotateY(360deg) scale(1); }
    }
    
    @keyframes phoneContentBounce {
      0%, 100% { transform: translateY(0px); }
      50% { transform: translateY(-8px); }
    }
    
    @keyframes phonePulse {
      0%, 100% { transform: scale(1); opacity: 0.3; }
      50% { transform: scale(1.2); opacity: 0.5; }
    }
    
    @keyframes phonePulseAlt {
      0%, 100% { transform: scale(1); opacity: 0.2; }
      50% { transform: scale(1.15); opacity: 0.4; }
    }
    
    @keyframes phoneStatsBounce {
      0%, 100% { transform: translateY(0px) scale(1); }
      50% { transform: translateY(-6px) scale(1.05); }
    }

    /* mini features grid under hero */
    .features-mini {
      display: grid;
      grid-template-columns: repeat(4, 1fr);
      gap: 1.5rem;
      margin-top: 3rem;
      padding-top: 3rem;
      border-top: 2px solid var(--border);
    }
    .feature-badge { text-align: center; color: var(--text-light); }
    .feature-badge i { font-size: 2rem; color: var(--primary); margin-bottom: 0.5rem; }
    .feature-badge p { font-size: 0.9rem; margin: 0; }

    /* ----- FEATURES SECTION (purple) ----- */
    .features {
      background: var(--gradient-1);
      color: white;
      position: relative;
      padding: 80px 0;
    }
    .features::before {
      content: ''; position: absolute; bottom: -2px; left: 0; width: 100%; height: 100px;
      background: url("data:image/svg+xml,%3Csvg viewBox='0 0 1200 120' preserveAspectRatio='none' xmlns='http://www.w3.org/2000/svg'%3E%3Cpath d='M0,50 Q300,100 600,50 T1200,50 L1200,120 L0,120 Z' fill='%23FFFFFF'/%3E%3C/svg%3E") repeat-x bottom;
      background-size: 1200px 100px;
      pointer-events: none;
    }
    .features-content {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 4rem;
      align-items: center;
      z-index: 2;
      position: relative;
    }
    .features-text h2 { color: white; margin-bottom: 1.5rem; }
    .features-text p { color: rgba(255,255,255,0.9); margin-bottom: 1rem; line-height: 1.8; }
    .features-list { list-style: none; margin-top: 2rem; }
    .features-list-item {
      display: flex; gap: 1rem; margin-bottom: 1.5rem; align-items: flex-start;
    }
    .features-list-item i { font-size: 1.5rem; color: #FFB347; min-width: 30px; }
    .features-list-item span { line-height: 1.5; }
    .feature-card-showcase {
      max-width: 400px; background: rgba(255,255,255,0.1); border-radius: 20px; padding: 2rem;
      backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.2); text-align: center;
    }
    .feature-card-showcase i { font-size: 80px; color: #FFB347; margin-bottom: 1rem; }

    /* ----- HOW IT WORKS ----- */
    .how-it-works { text-align: center; padding: 80px 0; background: white; }
    .how-it-works h2 { margin-bottom: 1rem; }
    .how-it-works > p { max-width: 600px; margin: 0 auto 3rem; font-size: 1.05rem; color: #2d3748; }
    .steps {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 3rem;
      margin-top: 3rem;
    }
    .step {
      position: relative;
      padding: 2rem;
      animation: fadeInUp 0.6s ease;
    }
    .step::before {
      content: ''; position: absolute; top: 0; left: 50%; transform: translateX(-50%);
      width: 80px; height: 80px; background: linear-gradient(135deg, var(--primary), var(--secondary));
      border-radius: 50%; z-index: 1;
    }
    .step-icon {
      position: absolute; top: 0; left: 50%; transform: translateX(-50%);
      width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
      color: white; font-size: 2rem; z-index: 2;
    }
    .step-content { margin-top: 100px; text-align: center; }
    .step-content h3 { margin-bottom: 1rem; color: var(--text-dark); }
    .step-content p { color: #4a5568; }

    /* ----- BENEFITS SECTION ----- */
    .benefits {
      background: var(--gradient-2);
      color: white;
      padding: 80px 0;
    }
    .benefits h2 { text-align: center; margin-bottom: 3rem; color: white; }
    .benefits-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 2rem;
    }
    .benefit-item {
      background: rgba(255,255,255,0.1); border-radius: 15px; padding: 2rem;
      backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.2); transition: 0.3s;
      animation: fadeInUp 0.6s ease;
    }
    .benefit-item:hover { background: rgba(255,255,255,0.2); transform: translateY(-5px); }
    .benefit-item i { font-size: 3rem; color: #FFB347; margin-bottom: 1rem; }
    .benefit-item h3 { color: white; margin-bottom: 1rem; }
    .benefit-item p { color: rgba(255,255,255,0.85); }

    /* ----- PRICING SECTION ----- */
    .pricing { padding: 80px 0; background: white; }
    .pricing-header { text-align: center; margin-bottom: 3rem; }
    .pricing-header h2 { margin-bottom: 1rem; }
    .pricing-cards {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 2rem;
      align-items: center;
    }
    .pricing-card {
      background: white; border-radius: 20px; padding: 3rem 2rem; text-align: center;
      box-shadow: 0 10px 30px rgba(0,0,0,0.05); border: 2px solid transparent;
      transition: 0.3s; position: relative;
      animation: scaleIn 0.6s ease;
    }
    .pricing-card.featured {
      border-color: var(--primary); transform: scale(1.02);
      box-shadow: 0 20px 40px rgba(107,71,181,0.15);
    }
    .pricing-badge {
      position: absolute; top: -15px; left: 50%; transform: translateX(-50%);
      background: var(--gradient-1); color: white; padding: 0.5rem 1.5rem;
      border-radius: 50px; font-size: 0.85rem; font-weight: 600;
    }
    .price { font-size: 3rem; font-weight: 700; color: var(--primary); margin: 1rem 0; }
    .price-period { color: var(--text-light); margin-bottom: 2rem; }
    .price-features { list-style: none; margin: 2rem 0; text-align: left; }
    .price-feature {
      padding: 0.75rem 0; border-bottom: 1px solid var(--border);
      display: flex; align-items: center; gap: 0.75rem;
    }
    .price-feature i { color: var(--success); }
    .price-feature.disabled { color: var(--text-light); }
    .price-feature.disabled i { color: var(--text-light); }

    /* ----- STATS ----- */
    .stats { background: var(--light); padding: 60px 0; }
    .stats-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px,1fr));
      gap: 2rem; text-align: center;
    }
    .stat-item h3 { font-size: 2.5rem; color: var(--primary); margin-bottom: 0.5rem; }
    .stat-item p { color: var(--text-light); }

    /* ----- CTA ----- */
    .cta {
      background: var(--gradient-1);
      color: white; text-align: center; padding: 80px 0;
    }
    .cta h2 { color: white; margin-bottom: 1rem; }
    .cta p { color: rgba(255,255,255,0.9); font-size: 1.1rem; margin-bottom: 2rem; }

    /* ----- FOOTER ----- */
    footer {
      background: #0c0c18;
      color: white;
      padding: 4rem 0 2rem;
    }
    .footer-content {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px,1fr));
      gap: 2.5rem;
    }
    .footer-section h4 { color: white; margin-bottom: 1.5rem; }
    .footer-section ul { list-style: none; }
    .footer-section li { margin-bottom: 0.75rem; }
    .footer-section a { color: rgba(255,255,255,0.7); text-decoration: none; transition: color 0.2s; }
    .footer-section a:hover { color: white; }
    .footer-bottom {
      border-top: 1px solid rgba(255,255,255,0.1);
      margin-top: 3rem; padding-top: 2rem;
      display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;
    }
    .social-links { display: flex; gap: 1rem; }
    .social-links a {
      display: inline-flex; width: 40px; height: 40px; background: rgba(255,255,255,0.1);
      border-radius: 50%; align-items: center; justify-content: center; transition: 0.2s;
      color: white; text-decoration: none;
    }
    .social-links a:hover { background: var(--primary); transform: scale(1.1); }

    /* ----- RESPONSIVE ----- */
    @media (max-width: 768px) {
      h1 { font-size: 2.5rem; }
      h2 { font-size: 2rem; }
      .hero-content { grid-template-columns: 1fr; gap: 2rem; }
      .hero-image { order: -1; }
      .phone-mockup { width: 250px; height: 500px; }
      .features-content { grid-template-columns: 1fr; }
      .hero-cta { flex-direction: column; }
      .features-mini { grid-template-columns: repeat(2,1fr); }
      .steps { grid-template-columns: 1fr; }
      .pricing-card.featured { transform: scale(1); }
      .footer-bottom { flex-direction: column; text-align: center; }
      .navbar-actions { display: none; }
      .toggle-menu { display: block; }
      .nav-menu { display: none; }
    }

    /* Theme and Language Button Mobile Styles */
    @media (max-width: 768px) {
      .navbar-actions {
        display: none;
        position: absolute;
        top: 100%;
        right: 20px;
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(10px);
        border-radius: 10px;
        padding: 10px;
        box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        flex-direction: column;
        gap: 8px;
        min-width: 120px;
        z-index: 1000;
      }

      .navbar.show-actions .navbar-actions {
        display: flex;
      }

      .toggle-actions {
        display: flex;
        align-items: center;
        justify-content: center;
      }

      .btn-icon, .dropdown-toggle {
        width: 100%;
        justify-content: center;
      }

      .dropdown-menu {
        position: static;
        opacity: 1;
        visibility: visible;
        transform: none;
        box-shadow: none;
        border: none;
        background: transparent;
        margin-top: 5px;
      }

      .dropdown-item {
        margin: 2px 0;
        padding: 8px 12px;
        border-radius: 6px;
      }
    }
  </style>
</head>
<body>
  <!-- floating animated shapes -->
  <div class="animated-bg">
    <div class="animated-shape shape1"></div>
    <div class="animated-shape shape2"></div>
    <div class="animated-shape shape3"></div>
  </div>

  <!-- fixed header -->
  <header>
    <div class="container">
      <div class="navbar">
        <a href="index.php" class="logo"><i class="fas fa-rocket"></i> Koudjou</a>
        <ul class="nav-menu">
          <li class="nav-item"><a href="#features" class="nav-link">Features</a></li>
          <li class="nav-item"><a href="#how" class="nav-link">How it Works</a></li>
          <li class="nav-item"><a href="#pricing" class="nav-link">Pricing</a></li>
          <li class="nav-item"><a href="#" class="nav-link">Blog</a></li>
          <li class="nav-item"><a href="#" class="nav-link">Contact</a></li>
        </ul>
        <div class="navbar-actions">
          <!-- Theme Toggle -->
          <button id="theme-toggle" class="btn-icon" title="Toggle Theme">
            <i class="fas fa-<?php echo $theme === 'dark' ? 'sun' : 'moon'; ?>"></i>
          </button>

          <!-- Language Selector -->
          <div class="dropdown">
            <button class="btn-icon dropdown-toggle" title="Change Language">
              <i class="fas fa-globe"></i>
              <span class="lang-code"><?php echo strtoupper($lang); ?></span>
            </button>
            <div class="dropdown-menu">
              <a href="?lang=en" class="dropdown-item <?php echo $lang === 'en' ? 'active' : ''; ?>">
                <i class="fas fa-check"></i> English
              </a>
              <a href="?lang=fr" class="dropdown-item <?php echo $lang === 'fr' ? 'active' : ''; ?>">
                <i class="fas fa-check"></i> Français
              </a>
            </div>
          </div>

          <a href="auth/login.php" class="btn btn-primary-light">Sign In</a>
          <a href="auth/register.php" class="btn btn-primary">Get Started</a>
        </div>
        <button class="toggle-actions"><i class="fas fa-ellipsis-v"></i></button>
        <button class="toggle-menu"><i class="fas fa-bars"></i></button>
      </div>
    </div>
  </header>

  <!-- HERO SECTION -->
  <section class="hero">
    <div class="container">
      <div class="hero-content">
        <div class="hero-text">
          <h1>Perfect App for more than just Fun</h1>
          <p>Learn, connect, and excel together. Koudjou combines education, community, and productivity in one powerful platform designed for your success.</p>
          <div class="hero-cta">
            <a href="auth/register.php" class="btn btn-primary">Start Free Trial</a>
            <a href="#" class="btn btn-primary-light">Watch Demo</a>
          </div>
          <!-- mini feature badges -->
          <div class="features-mini">
            <div class="feature-badge"><i class="fas fa-bolt"></i><p>Lightning Fast</p></div>
            <div class="feature-badge"><i class="fas fa-shield-alt"></i><p>Secure & Safe</p></div>
            <div class="feature-badge"><i class="fas fa-users"></i><p>Community</p></div>
            <div class="feature-badge"><i class="fas fa-headset"></i><p>24/7 Support</p></div>
          </div>
        </div>
        <div class="hero-image">
          <div class="phone-mockup">
            <div class="phone-screen">
              <div class="phone-slideshow">
                <!-- Dashboard Slide -->
                <div class="phone-slide active" data-slide="dashboard">
                  <div class="phone-screen-content">
                    <div class="phone-header">
                      <i class="fas fa-tachometer-alt"></i>
                      <h3>Dashboard</h3>
                    </div>
                    <div class="phone-interface">
                      <div class="dashboard-stats">
                        <div class="stat-item"><i class="fas fa-file-alt"></i><span>12 Papers</span></div>
                        <div class="stat-item"><i class="fas fa-brain"></i><span>8 Quizzes</span></div>
                        <div class="stat-item"><i class="fas fa-users"></i><span>24 Connections</span></div>
                      </div>
                      <div class="recent-activity">
                        <div class="activity-item">✓ Completed "Machine Learning Basics"</div>
                        <div class="activity-item">📄 Published new research paper</div>
                        <div class="activity-item">💬 New message from Dr. Smith</div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Papers Slide -->
                <div class="phone-slide" data-slide="papers">
                  <div class="phone-screen-content">
                    <div class="phone-header">
                      <i class="fas fa-file-alt"></i>
                      <h3>Research Papers</h3>
                    </div>
                    <div class="phone-interface">
                      <div class="paper-list">
                        <div class="paper-item">
                          <div class="paper-title">AI in Healthcare</div>
                          <div class="paper-meta">Dr. Johnson • 2024</div>
                          <div class="paper-status">Published</div>
                        </div>
                        <div class="paper-item">
                          <div class="paper-title">Quantum Computing</div>
                          <div class="paper-meta">Prof. Davis • 2024</div>
                          <div class="paper-status">In Review</div>
                        </div>
                        <div class="paper-item">
                          <div class="paper-title">Data Science Methods</div>
                          <div class="paper-meta">Dr. Wilson • 2024</div>
                          <div class="paper-status">Draft</div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Quizzes Slide -->
                <div class="phone-slide" data-slide="quizzes">
                  <div class="phone-screen-content">
                    <div class="phone-header">
                      <i class="fas fa-brain"></i>
                      <h3>Interactive Quizzes</h3>
                    </div>
                    <div class="phone-interface">
                      <div class="quiz-card">
                        <h4>Python Fundamentals</h4>
                        <div class="quiz-progress">
                          <div class="progress-bar" style="width: 75%"></div>
                        </div>
                        <div class="quiz-score">Score: 85%</div>
                      </div>
                      <div class="quiz-card">
                        <h4>Machine Learning</h4>
                        <div class="quiz-progress">
                          <div class="progress-bar" style="width: 60%"></div>
                        </div>
                        <div class="quiz-score">Score: 78%</div>
                      </div>
                      <div class="quiz-options">
                        <button class="quiz-btn">Continue Quiz</button>
                        <button class="quiz-btn secondary">View Results</button>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Forum Slide -->
                <div class="phone-slide" data-slide="forum">
                  <div class="phone-screen-content">
                    <div class="phone-header">
                      <i class="fas fa-users"></i>
                      <h3>Community Forum</h3>
                    </div>
                    <div class="phone-interface">
                      <div class="forum-posts">
                        <div class="forum-post">
                          <div class="post-author">Dr. Johnson</div>
                          <div class="post-title">Discussion: AI Ethics</div>
                          <div class="post-meta">2h ago • 15 replies</div>
                        </div>
                        <div class="forum-post">
                          <div class="post-author">Prof. Davis</div>
                          <div class="post-title">Research Collaboration</div>
                          <div class="post-meta">5h ago • 8 replies</div>
                        </div>
                        <div class="forum-post">
                          <div class="post-author">Student Council</div>
                          <div class="post-title">Upcoming Conference</div>
                          <div class="post-meta">1d ago • 23 replies</div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- Messages Slide -->
                <div class="phone-slide" data-slide="messages">
                  <div class="phone-screen-content">
                    <div class="phone-header">
                      <i class="fas fa-comments"></i>
                      <h3>Direct Messages</h3>
                    </div>
                    <div class="phone-interface">
                      <div class="message-list">
                        <div class="message-item">
                          <div class="message-avatar">DS</div>
                          <div class="message-content">
                            <div class="message-sender">Dr. Smith</div>
                            <div class="message-preview">Great work on your paper!</div>
                            <div class="message-time">2m ago</div>
                          </div>
                        </div>
                        <div class="message-item">
                          <div class="message-avatar">MJ</div>
                          <div class="message-content">
                            <div class="message-sender">Maria Johnson</div>
                            <div class="message-preview">Thanks for the feedback</div>
                            <div class="message-time">1h ago</div>
                          </div>
                        </div>
                        <div class="message-item">
                          <div class="message-avatar">RC</div>
                          <div class="message-content">
                            <div class="message-sender">Research Council</div>
                            <div class="message-preview">Conference registration open</div>
                            <div class="message-time">3h ago</div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Slideshow Navigation -->
              <div class="slideshow-nav">
                <button class="slide-nav-btn active" data-slide="dashboard"></button>
                <button class="slide-nav-btn" data-slide="papers"></button>
                <button class="slide-nav-btn" data-slide="quizzes"></button>
                <button class="slide-nav-btn" data-slide="forum"></button>
                <button class="slide-nav-btn" data-slide="messages"></button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- FEATURES HIGHLIGHT (purple) -->
  <section class="features" id="features">
    <div class="container">
      <div class="features-content">
        <div class="features-text">
          <h2>That will boost your productivity</h2>
          <p>Experience a new way to learn, collaborate, and grow. Our platform brings together everything you need to succeed.</p>
          <ul class="features-list">
            <li class="features-list-item"><i class="fas fa-check-circle"></i><span>Interactive Learning Modules</span></li>
            <li class="features-list-item"><i class="fas fa-check-circle"></i><span>Real-time Collaboration Tools</span></li>
            <li class="features-list-item"><i class="fas fa-check-circle"></i><span>Community Forums & Networking</span></li>
            <li class="features-list-item"><i class="fas fa-check-circle"></i><span>Progress Tracking & Analytics</span></li>
            <li class="features-list-item"><i class="fas fa-check-circle"></i><span>Certification Programs</span></li>
          </ul>
          <a href="#" class="btn btn-outline-light" style="margin-top: 2rem;">Explore Features</a>
        </div>
        <div class="features-image">
          <div class="feature-card-showcase">
            <i class="fas fa-layer-group"></i>
            <h3>Advanced Features</h3>
            <p>All tools you need in one place</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- HOW IT WORKS -->
  <section class="how-it-works" id="how">
    <div class="container">
      <p class="section-subtitle">Discover Our Platform</p>
      <h2>Let's See How It Works</h2>
      <p>Simple yet powerful. Get started in minutes and unlock your potential.</p>
      <div class="steps">
        <div class="step">
          <div class="step-icon"><i class="fas fa-user-plus"></i></div>
          <div class="step-content"><h3>Create Account</h3><p>Sign up quickly and start your learning journey</p></div>
        </div>
        <div class="step">
          <div class="step-icon"><i class="fas fa-book"></i></div>
          <div class="step-content"><h3>Choose Courses</h3><p>Browse from hundreds of quality courses</p></div>
        </div>
        <div class="step">
          <div class="step-icon"><i class="fas fa-graduation-cap"></i></div>
          <div class="step-content"><h3>Learn & Grow</h3><p>Master new skills with interactive content</p></div>
        </div>
      </div>
    </div>
  </section>

  <!-- BENEFITS -->
  <section class="benefits">
    <div class="container">
      <h2>Delivering Exceptional User Experience</h2>
      <div class="benefits-grid">
        <div class="benefit-item"><i class="fas fa-rocket"></i><h3>Free Trial</h3><p>14 days full access, no credit card</p></div>
        <div class="benefit-item"><i class="fas fa-chart-line"></i><h3>Expert Data & Quality</h3><p>Curated by industry experts</p></div>
        <div class="benefit-item"><i class="fas fa-mobile-alt"></i><h3>Mobile Friendly</h3><p>Learn anywhere, anytime</p></div>
        <div class="benefit-item"><i class="fas fa-cog"></i><h3>Easy to Manage</h3><p>Intuitive interface for everyone</p></div>
      </div>
    </div>
  </section>

  <!-- PRICING -->
  <section class="pricing" id="pricing">
    <div class="container">
      <div class="pricing-header">
        <p class="section-subtitle">Choose Your Plan</p>
        <h2>Simple Pricing Plans</h2>
        <p>Start free and upgrade anytime. No hidden fees.</p>
      </div>
      <div class="pricing-cards">
        <!-- starter -->
        <div class="pricing-card">
          <h3>Starter</h3>
          <div class="price">$0</div>
          <div class="price-period">Forever Free</div>
          <ul class="price-features">
            <li class="price-feature"><i class="fas fa-check"></i><span>5 Courses</span></li>
            <li class="price-feature"><i class="fas fa-check"></i><span>Community Access</span></li>
            <li class="price-feature disabled"><i class="fas fa-times"></i><span>Certification</span></li>
            <li class="price-feature disabled"><i class="fas fa-times"></i><span>Priority Support</span></li>
            <li class="price-feature disabled"><i class="fas fa-times"></i><span>Advanced Analytics</span></li>
          </ul>
          <a href="auth/register.php" class="btn btn-primary-light" style="width:100%;">Get Started</a>
        </div>
        <!-- professional (featured) -->
        <div class="pricing-card featured">
          <div class="pricing-badge">Most Popular</div>
          <h3>Professional</h3>
          <div class="price">$9.99</div>
          <div class="price-period">per month</div>
          <ul class="price-features">
            <li class="price-feature"><i class="fas fa-check"></i><span>Unlimited Courses</span></li>
            <li class="price-feature"><i class="fas fa-check"></i><span>Community Access</span></li>
            <li class="price-feature"><i class="fas fa-check"></i><span>Certification</span></li>
            <li class="price-feature"><i class="fas fa-check"></i><span>Priority Support</span></li>
            <li class="price-feature disabled"><i class="fas fa-times"></i><span>Advanced Analytics</span></li>
          </ul>
          <a href="auth/register.php" class="btn btn-primary" style="width:100%;">Start Free Trial</a>
        </div>
        <!-- enterprise -->
        <div class="pricing-card">
          <h3>Enterprise</h3>
          <div class="price">Custom</div>
          <div class="price-period">Contact Sales</div>
          <ul class="price-features">
            <li class="price-feature"><i class="fas fa-check"></i><span>Everything in Pro</span></li>
            <li class="price-feature"><i class="fas fa-check"></i><span>Advanced Analytics</span></li>
            <li class="price-feature"><i class="fas fa-check"></i><span>Dedicated Support</span></li>
            <li class="price-feature"><i class="fas fa-check"></i><span>Custom Integration</span></li>
            <li class="price-feature"><i class="fas fa-check"></i><span>Team Collaboration</span></li>
          </ul>
          <a href="#" class="btn btn-primary-light" style="width:100%;">Contact Us</a>
        </div>
      </div>
    </div>
  </section>

  <!-- STATS -->
  <section class="stats">
    <div class="container">
      <div class="stats-grid">
        <div class="stat-item"><h3>455M+</h3><p>Active Users</p></div>
        <div class="stat-item"><h3>15K+</h3><p>Premium Courses</p></div>
        <div class="stat-item"><h3>98.9%</h3><p>Satisfaction Rate</p></div>
        <div class="stat-item"><h3>150+</h3><p>Countries</p></div>
      </div>
    </div>
  </section>

  <!-- CTA -->
  <section class="cta">
    <div class="container">
      <h2>Ready to Transform Your Learning?</h2>
      <p>Join thousands of learners already achieving their goals</p>
      <a href="auth/register.php" class="btn btn-primary-light" style="color: var(--primary); background: white;">Start Your Free Trial</a>
    </div>
  </section>

  <!-- FOOTER -->
  <footer>
    <div class="container">
      <div class="footer-content">
        <div class="footer-section"><h4>Koudjou</h4><p>Empowering learners worldwide with quality education and community.</p></div>
        <div class="footer-section"><h4>Product</h4><ul><li><a href="#">Features</a></li><li><a href="#">Pricing</a></li><li><a href="#">Security</a></li><li><a href="#">Roadmap</a></li></ul></div>
        <div class="footer-section"><h4>Company</h4><ul><li><a href="#">About Us</a></li><li><a href="#">Blog</a></li><li><a href="#">Careers</a></li><li><a href="#">Press</a></li></ul></div>
        <div class="footer-section"><h4>Legal</h4><ul><li><a href="#">Privacy Policy</a></li><li><a href="#">Terms</a></li><li><a href="#">Cookie Policy</a></li><li><a href="#">Contact</a></li></ul></div>
      </div>
      <div class="footer-bottom">
        <p>&copy; 2026 Koudjou. All rights reserved.</p>
        <div class="social-links">
          <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
          <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
          <a href="#" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
          <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
        </div>
      </div>
    </div>
  </footer>

  <script>
    document.addEventListener('DOMContentLoaded', function() {
    // Prevent any download behavior - ensure all links navigate properly
    document.addEventListener('click', function(e) {
      const link = e.target.closest('a');
      if (link) {
        const href = link.getAttribute('href');
        
        // Prevent default for internal PHP links to ensure proper navigation
        if (href && href.endsWith('.php')) {
          // Let the browser handle the navigation naturally
          // No preventDefault, just log for debugging
          console.log('Navigating to:', href);
        }
      }
    });

    // Smooth scroll for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
      anchor.addEventListener('click', function (e) {
        const href = this.getAttribute('href');
        if (href !== '#') {
          e.preventDefault();
          const target = document.querySelector(href);
          if (target) {
            target.scrollIntoView({ behavior: 'smooth' });
          }
        }
      });
    });

    // Mobile menu toggle
    const toggleMenu = document.querySelector('.toggle-menu');
    const navMenu = document.querySelector('.nav-menu');
    if (toggleMenu) {
      toggleMenu.addEventListener('click', function() {
        navMenu.style.display = navMenu.style.display === 'flex' ? 'none' : 'flex';
      });
    }

    // Mobile actions toggle
    const toggleActions = document.querySelector('.toggle-actions');
    const navbar = document.querySelector('.navbar');
    if (toggleActions && navbar) {
      toggleActions.addEventListener('click', function() {
        navbar.classList.toggle('show-actions');
      });
    }

    // Add scroll animations to elements
    const observerOptions = {
      threshold: 0.1,
      rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver(function(entries) {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          entry.target.style.animation = 'fadeInUp 0.6s ease forwards';
          observer.unobserve(entry.target);
        }
      });
    }, observerOptions);

    document.querySelectorAll('.step, .benefit-item, .pricing-card').forEach(el => {
      observer.observe(el);
    });

    // Phone animation controller
    const phoneMockup = document.querySelector('.phone-mockup');
    if (phoneMockup) {
      // Add interactive hover effect
      phoneMockup.addEventListener('mouseenter', function() {
        this.style.animationPlayState = 'paused';
        this.style.transform = 'scale(1.05) rotateX(-10deg) rotateY(10deg)';
      });
      
      phoneMockup.addEventListener('mouseleave', function() {
        this.style.animationPlayState = 'running';
        this.style.transform = '';
      });
    }

    // ============================================
    // THEME SWITCHING FUNCTIONALITY
    // ============================================

    // Theme toggle functionality
    const themeToggle = document.getElementById('theme-toggle');
    if (themeToggle) {
      themeToggle.addEventListener('click', function() {
        const html = document.documentElement;
        const isDark = html.classList.contains('dark-mode');
        
        if (isDark) {
          // Switch to light mode
          html.classList.remove('dark-mode');
          this.innerHTML = '<i class="fas fa-moon"></i>';
          setTheme('light');
        } else {
          // Switch to dark mode
          html.classList.add('dark-mode');
          this.innerHTML = '<i class="fas fa-sun"></i>';
          setTheme('dark');
        }
        
        // Add transition effect
        document.body.style.transition = 'background-color 0.3s ease, color 0.3s ease';
        setTimeout(() => {
          document.body.style.transition = '';
        }, 300);
      });
    }

    // Set theme function
    function setTheme(theme) {
      fetch('api/theme.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ theme: theme })
      })
      .then(response => response.json())
      .then(data => {
        if (!data.success) {
          console.warn('Theme preference not saved:', data.message);
        }
      })
      .catch(error => {
        console.error('Error saving theme preference:', error);
      });
    }

    // ============================================
    // LANGUAGE SWITCHING FUNCTIONALITY
    // ============================================

    // Language dropdown functionality
    const languageDropdowns = document.querySelectorAll('.dropdown');
    languageDropdowns.forEach(dropdown => {
      const toggle = dropdown.querySelector('.dropdown-toggle');
      const menu = dropdown.querySelector('.dropdown-menu');
      
      if (toggle && menu) {
        toggle.addEventListener('click', function(e) {
          e.stopPropagation();
          dropdown.classList.toggle('active');
        });
        
        // Close dropdown when clicking outside
        document.addEventListener('click', function(e) {
          if (!dropdown.contains(e.target)) {
            dropdown.classList.remove('active');
          }
        });
        
        // Handle language selection
        const languageLinks = menu.querySelectorAll('.dropdown-item');
        languageLinks.forEach(link => {
          link.addEventListener('click', function(e) {
            e.preventDefault();
            const lang = this.getAttribute('href').split('=')[1];
            setLanguage(lang);
          });
        });
      }
    });

    // Set language function
    function setLanguage(lang) {
      fetch('api/language.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ language: lang })
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          // Reload the page to apply new language
          window.location.reload();
        } else {
          console.warn('Language preference not saved:', data.message);
        }
      })
      .catch(error => {
        console.error('Error saving language preference:', error);
      });
    }

    // ============================================
    // PHONE SLIDESHOW FUNCTIONALITY
    // ============================================

    // Phone slideshow functionality
    let currentSlide = 0;
    const slides = document.querySelectorAll('.phone-slide');
    const slideNavBtns = document.querySelectorAll('.slide-nav-btn');
    let slideshowInterval;

    function showSlide(index) {
      // Hide all slides
      slides.forEach(slide => slide.classList.remove('active'));
      slideNavBtns.forEach(btn => btn.classList.remove('active'));

      // Show current slide
      slides[index].classList.add('active');
      slideNavBtns[index].classList.add('active');

      currentSlide = index;
    }

    function nextSlide() {
      currentSlide = (currentSlide + 1) % slides.length;
      showSlide(currentSlide);
    }

    function startSlideshow() {
      slideshowInterval = setInterval(nextSlide, 2000); // Change slide every 2 seconds
    }

    function stopSlideshow() {
      clearInterval(slideshowInterval);
    }

    // Initialize slideshow
    if (slides.length > 0 && slideNavBtns.length > 0) {
      // Set up navigation button clicks
      slideNavBtns.forEach((btn, index) => {
        btn.addEventListener('click', () => {
          showSlide(index);
          stopSlideshow();
          startSlideshow(); // Restart with new timing
        });
      });

      // Start automatic slideshow
      startSlideshow();

      // Pause on hover
      const phoneMockup = document.querySelector('.phone-mockup');
      if (phoneMockup) {
        phoneMockup.addEventListener('mouseenter', stopSlideshow);
        phoneMockup.addEventListener('mouseleave', startSlideshow);
      }
    }

    // ============================================
    // BACKGROUND BUBBLE ANIMATION
    // ============================================

    // create a single bubble div with random properties
    function createBubble() {
      const bubble = document.createElement('div');
      bubble.classList.add('bubble');
      const size = Math.random() * 60 + 20; // 20-80px
      bubble.style.width = `${size}px`;
      bubble.style.height = `${size}px`;
      bubble.style.left = `${Math.random() * 100}%`;
      bubble.style.background = `hsla(${Math.random() * 360}, 70%, 80%, 0.5)`;
      bubble.style.setProperty('--x-move', `${(Math.random() - 0.5) * 200}px`);
      bubble.style.animationDuration = `${Math.random() * 10 + 10}s`; // 10-20s
      document.body.appendChild(bubble);
      bubble.addEventListener('animationend', () => {
        bubble.remove();
      });
    }

    // initial batch
    for (let i = 0; i < 25; i++) createBubble();
    // continuously spawn new bubbles
    setInterval(createBubble, 2000);

    // ============================================
    // DARK MODE CSS OVERRIDES
    // ============================================

    // Apply dark mode styles if needed
    if (document.documentElement.classList.contains('dark-mode')) {
      const style = document.createElement('style');
      style.textContent = `
        html.dark-mode body {
          background: #0f0f1a;
          color: #f7fafc;
        }
        html.dark-mode header {
          background: rgba(15, 15, 26, 0.95);
          backdrop-filter: blur(12px);
        }
        html.dark-mode .hero {
          background: linear-gradient(135deg, #0f0f1a 0%, #1a1a2e 100%);
        }
        html.dark-mode .features {
          background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
        }
        html.dark-mode .benefits {
          background: linear-gradient(135deg, #16213e 0%, #0f0f1a 100%);
        }
        html.dark-mode .pricing { background: #0f0f1a; }
        html.dark-mode .stats { background: #1a1a2e; }
        html.dark-mode .cta { background: var(--gradient-1); }
        html.dark-mode footer { background: #0a0a14; }
        html.dark-mode .card,
        html.dark-mode .pricing-card {
          background: #1a1a2e;
          border-color: #2d3748;
          color: #f7fafc;
        }
        html.dark-mode .dropdown-menu {
          background: #1a1a2e;
          border-color: #2d3748;
        }
        html.dark-mode .dropdown-item {
          color: #cbd5e0;
        }
        html.dark-mode .dropdown-item:hover {
          background: #2d3748;
        }
        
        /* Dark mode slideshow styles */
        html.dark-mode .stat-item,
        html.dark-mode .activity-item,
        html.dark-mode .paper-item,
        html.dark-mode .quiz-card,
        html.dark-mode .forum-post,
        html.dark-mode .message-item {
          background: rgba(255,255,255,0.05);
          border-color: rgba(255,255,255,0.1);
        }
        
        html.dark-mode .paper-status {
          background: rgba(255,255,255,0.1);
        }
        
        html.dark-mode .quiz-btn.secondary {
          background: rgba(255,255,255,0.1);
        }
        html.dark-mode .bubble {
          opacity: 0.2;
        }
      `;
      document.head.appendChild(style);
    }

    });
  </script>
</body>
</html>
