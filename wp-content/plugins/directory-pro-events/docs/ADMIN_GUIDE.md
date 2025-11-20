# DPRO Events Admin Guide

This guide explains admin features including analytics, webhooks, external API key setup, phpqrcode download, and FullCalendar bundling.

- Analytics: Settings -> DPRO Events -> Analytics
- To get analytics via REST: GET /wp-json/dpro-events/v1/analytics/event/{id} (admin only)


## Check-in
Admin -> Event Check-in page allows scanning/pasting tokens to mark attendees as checked-in.

## Analytics & Exports
Use DPRO Analytics admin page to run ranges and export CSV. Charts use Chart.js CDN.

## iCal
User iCal feed available at /wp-json/dpro-events/v1/ical/user/{user_id}
