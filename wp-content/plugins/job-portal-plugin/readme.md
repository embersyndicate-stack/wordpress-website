# Frontend Job Portal

A WordPress plugin that delivers an entirely frontend React dashboard for managing job listings, application forms, and incoming applications. Administrators can grant the `job_manager` role to trusted users so they can create jobs, design bespoke application forms, and review candidates without touching the wp-admin area.

## Features

- React-powered dashboard rendered via the `[job_portal_dashboard]` shortcode.
- Custom post types for job listings and job applications.
- Role-based permissions so only managers and admins can post jobs or review applicants.
- Visual form builder that stores reusable application forms in the WordPress options table.
- Applicants can upload resumes and submit dynamic forms directly from the frontend.
- REST API endpoints under `/wp-json/job-portal/v1/` for jobs, forms, and applications.

## Installation

1. Copy the `job-portal-plugin` directory into your WordPress installation's `wp-content/plugins/` folder.
2. Activate **Frontend Job Portal** from the plugins screen.
3. Use the shortcode `[job_portal_dashboard]` on any page to expose the dashboard.
4. Assign the **Job Manager** role to users who should create and manage job listings.

## Development Notes

The dashboard is powered by the React build bundled with WordPress (`wp.element`). No additional build tooling is required. All REST endpoints require the standard `X-WP-Nonce` header which is localized into the dashboard script automatically.
