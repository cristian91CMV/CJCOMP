<style>
    /* =========================
   BASE RESPONSIVE
========================= */

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    html {
        font-size: 16px;
    }

    @media (max-width: 576px) {
        html {
            font-size: 14px;
        }
    }

    body {
        font-family: 'Poppins', sans-serif;
        background-color: #f4f7f6;
        overflow-x: hidden;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
    }

    main {
        flex: 1;
        width: 100%;
    }

    /* =========================
   HEADER / NAVBAR RESPONSIVE
========================= */

    .header {
        background-color: #0f172a;
        transition: all 0.3s;
        width: 100%;
    }

    .navbar {
        background-color: #0f172a !important;
        border-bottom: 3px solid #06b6d4;
        padding: 0.75rem 0 !important;
    }

    @media (max-width: 768px) {
        .navbar {
            padding: 0.5rem 0 !important;
        }
    }

    .navbar-brand span {
        font-size: clamp(1rem, 5vw, 1.2rem);
        letter-spacing: 1px;
    }

    .navbar-nav .nav-link {
        color: rgba(255, 255, 255, 0.7);
        font-size: clamp(0.75rem, 2vw, 0.875rem);
        font-weight: 600;
        transition: 0.3s;
        padding: 0.5rem 0.5rem !important;
    }

    .navbar-nav .nav-link:hover,
    .navbar-nav .nav-link.active {
        color: #06b6d4;
    }

    .navbar-toggler {
        outline: none;
        border: none !important;
        padding: 0.25rem 0.5rem;
    }

    .navbar-toggler-icon {
        background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 30 30'%3e%3cpath stroke='rgba(6, 182, 212)' stroke-linecap='round' stroke-miterlimit='10' stroke-width='2' d='M4 7h22M4 15h22M4 23h22'/%3e%3c/svg%3e");
    }

    /* MOBILE NAV */
    @media (max-width: 767px) {
        .navbar-nav {
            text-align: center;
            padding: 10px 0;
        }

        .navbar-nav .nav-item {
            padding: 5px 0;
        }

        .navbar-nav .dropdown-menu {
            position: static;
            float: none;
            background: #1a2234;
            border: 1px solid rgba(6, 182, 212, 0.2);
            text-align: center;
            margin: 5px 0;
        }

        .navbar-nav .dropdown-item {
            color: rgba(255, 255, 255, 0.7);
            font-size: 0.875rem;
        }

        .navbar-nav .dropdown-item:hover {
            color: #06b6d4;
            background: rgba(6, 182, 212, 0.1);
        }
    }

    /* =========================
   HERO RESPONSIVE
========================= */

    .hero-custom {
        background: linear-gradient(135deg, #0f172a 0%, #1e59a5 100%);
        padding: clamp(40px, 10vw, 100px) 0;
        color: white;
        border-radius: 0 0 clamp(20px, 5vw, 50px) clamp(20px, 5vw, 50px);
        position: relative;
        overflow: hidden;
    }

    .hero-content {
        position: relative;
        z-index: 2;
    }

    .hero-title {
        font-size: clamp(1.75rem, 8vw, 3.5rem);
        font-weight: 800;
        letter-spacing: -1px;
        line-height: 1.1;
        margin-bottom: 1rem;
    }

    .text-cyan {
        color: #22d3ee;
    }

    /* DECORATIVE SHAPES */
    .shape-blob {
        position: absolute;
        background: rgba(6, 182, 212, 0.1);
        height: 300px;
        width: 300px;
        border-radius: 50%;
        filter: blur(50px);
        z-index: 1;
    }

    @media (max-width: 992px) {
        .shape-blob {
            height: 200px;
            width: 200px;
        }
    }

    @media (max-width: 576px) {
        .shape-blob {
            display: none;
        }
    }

    /* =========================
   CARDS / FEATURES RESPONSIVE
========================= */

    .feature-card {
        background: #0f172a;
        border: none;
        border-radius: 20px;
        transition: all 0.3s ease;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.05);
        height: 100%;
    }

    .feature-card:hover {
        transform: translateY(-8px);
        box-shadow: 0 20px 40px rgba(0, 0, 0, 0.1);
    }

    .icon-box {
        width: clamp(50px, 10vw, 60px);
        height: clamp(50px, 10vw, 60px);
        color: #06b6d4;
        display: flex;
        align-items: center;
        justify-content: center;
        border-radius: 15px;
        font-size: clamp(1.25rem, 3vw, 1.5rem);
        margin-bottom: 20px;
    }

    /* =========================
   SECTIONS / BACKGROUNDS RESPONSIVE
========================= */

    .background {
        background: linear-gradient(135deg, #0f172a 0%, #19456e 100%);
    }

    /* =========================
   TABLES RESPONSIVE
========================= */

    .table-responsive {
        overflow-x: auto;
        border-radius: 15px;
        -webkit-overflow-scrolling: touch;
    }

    .table {
        font-size: clamp(0.75rem, 2vw, 0.875rem);
    }

    .table thead th {
        white-space: nowrap;
        padding: 0.75rem;
    }

    @media (max-width: 576px) {
        .table thead th {
            padding: 0.5rem 0.25rem;
            font-size: 0.65rem;
        }

        .table tbody td {
            padding: 0.5rem 0.25rem;
            font-size: 0.65rem;
        }
    }

    /* =========================
   CARDS GENERAL RESPONSIVE
========================= */

    .card {
        background-color: #0f172a;
        color: #fff;
        border-radius: 20px;
        border: 0;
    }

    .card-header {
        border-radius: 20px 20px 0 0 !important;
    }

    .card-body {
        padding: clamp(1rem, 3vw, 2rem);
    }

    /* =========================
   FOOTER RESPONSIVE
========================= */

    .footer {
        background: #0f172a;
        color: #fff;
        padding: clamp(2rem, 5vw, 3rem) 0 clamp(1rem, 2vw, 1.5rem);
        margin-top: auto;
        width: 100%;
    }

    .footer h4 {
        font-size: clamp(1rem, 3vw, 1.5rem);
        font-weight: bold;
        color: #06b6d4;
        margin-bottom: 15px;
    }

    .footer-links ul {
        list-style: none;
        padding: 0;
    }

    .footer-links li {
        padding: 8px 0;
        border-bottom: 1px solid rgba(255, 255, 255, 0.05);
    }

    .footer-links a {
        color: rgba(255, 255, 255, 0.6);
        text-decoration: none;
        transition: 0.3s;
        font-size: clamp(0.75rem, 2vw, 0.875rem);
    }

    .footer-links a:hover {
        color: #fff;
        padding-left: 5px;
    }

    .social-links a {
        font-size: clamp(1rem, 3vw, 1.25rem);
        color: rgba(255, 255, 255, 0.7);
        margin-right: 15px;
        transition: 0.3s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .social-links a:hover {
        color: #06b6d4;
    }

    /* =========================
   FORMS RESPONSIVE
========================= */

    .form-control,
    .form-select {
        background-color: #1a2234 !important;
        border: 1px solid #2d3748;
        color: white;
        font-size: clamp(0.875rem, 2vw, 1rem);
        padding: 0.5rem 0.75rem;
    }

    @media (max-width: 576px) {

        .form-control,
        .form-select {
            padding: 0.375rem 0.5rem;
        }
    }

    .form-control:focus,
    .form-select:focus {
        border-color: #06b6d4;
        box-shadow: 0 0 0 0.2rem rgba(6, 182, 212, 0.25);
        background-color: #1a2234 !important;
        color: white;
    }

    .form-label {
        color: rgba(255, 255, 255, 0.8);
        font-size: clamp(0.75rem, 2vw, 0.875rem);
        margin-bottom: 0.5rem;
    }

    /* =========================
   BUTTONS RESPONSIVE
========================= */

    .btn {
        font-size: clamp(0.75rem, 2vw, 1rem);
        padding: clamp(0.4rem, 1.5vw, 0.6rem) clamp(1rem, 3vw, 1.5rem);
        border-radius: 10px;
        transition: all 0.3s ease;
    }

    .btn-block {
        width: 100%;
    }

    /* =========================
   MODALS RESPONSIVE
========================= */

    .modal-dialog {
        max-width: min(95vw, 500px);
    }

    @media (max-width: 576px) {
        .modal-dialog {
            margin: 0.5rem;
        }

        .modal-body,
        .modal-header {
            padding: clamp(1rem, 3vw, 1.5rem);
        }
    }

    /* =========================
   NOTIFICATIONS RESPONSIVE
========================= */

    .notificaciones-container {
        position: fixed;
        top: clamp(15px, 3vw, 30px);
        right: clamp(15px, 3vw, 30px);
        z-index: 9999;
        width: clamp(250px, 90vw, 350px);
        max-height: 80vh;
        overflow-y: auto;
    }

    @media (max-width: 576px) {
        .notificaciones-container {
            bottom: 20px;
            top: auto;
        }
    }

    .alert-custom {
        background: #0f172a;
        color: white;
        border-radius: 12px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.5);
        margin-bottom: 10px;
        font-size: clamp(0.75rem, 2vw, 0.875rem);
        padding: clamp(0.75rem, 2vw, 1rem);
    }

    /* =========================
   UTILITY RESPONSIVE CLASSES
========================= */

    @media (max-width: 576px) {
        .hide-mobile {
            display: none !important;
        }
    }

    @media (min-width: 577px) and (max-width: 768px) {
        .hide-tablet {
            display: none !important;
        }
    }

    /* =========================
   TABS RESPONSIVE
========================= */

    .nav-tabs {
        border-bottom: 2px solid #e0e0e0;
    }

    .nav-tabs .nav-link {
        color: rgba(0, 0, 0, 0.5);
        border: none;
        border-bottom: 3px solid transparent;
        font-weight: 600;
        padding: clamp(0.5rem, 2vw, 0.75rem) clamp(0.75rem, 3vw, 1.25rem);
        font-size: clamp(0.75rem, 2vw, 0.875rem);
        transition: all 0.3s ease;
        background-color: #f8f9fa;
        margin-right: 5px;
        border-radius: 5px 5px 0 0;
    }

    .nav-tabs .nav-link:hover {
        color: #06b6d4;
        border-bottom-color: #06b6d4;
        background-color: #e8f4f8;
    }

    .nav-tabs .nav-link.active {
        color: #06b6d4;
        background-color: transparent;
        border-bottom-color: #06b6d4;
        font-weight: 700;
    }

    .tab-pane {
        padding: clamp(1rem, 3vw, 2rem) 0;
    }

    @media (max-width: 576px) {
        .nav-tabs {
            flex-wrap: wrap;
        }

        .nav-tabs .nav-link {
            flex: 1 1 50%;
            text-align: center;
            margin-right: 0;
        }
    }

    /* =========================
   ACCESSIBILITY & PERFORMANCE
========================= */

    @media (prefers-reduced-motion: reduce) {
        * {
            animation: none !important;
            transition: none !important;
        }
    }
</style>
